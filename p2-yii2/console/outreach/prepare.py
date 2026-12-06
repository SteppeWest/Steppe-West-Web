"""Prepare private Numbers-extraction JSON for review; never connect to a DB.

The extraction contains cached typed cell values from numbers-parser. This
program emits a normalised manifest and an HTML review outside tracked files.
No private source data belongs in this directory or version control.
"""
import argparse
import collections
import datetime
import hashlib
import html
import json
import os
import re
import unicodedata
import urllib.parse

LANGUAGES = dict(zip(
    ['Azerbaijani','Baloch','Bashkir','Bulgarian','Buryat','Chechen','Chinese','Crimean Tatar','Czech','Dutch','English','Georgian','German','Hebrew','Hungarian','Indonesian','Japanese','Kalmyk','Kazakh','Kyrgyz','Latvian','Mongolian','Pashto','Persian','Polish','Portuguese','Russian','Spanish','Tajik','Tatar','Turkish','Turkmen','Tuvan','Ukrainian','Uyghur','Uzbek','Yakut'],
    ['aze','bal','bak','bul','bua','che','zho','crh','ces','nld','eng','kat','deu','heb','hun','ind','jpn','xal','kaz','kir','lav','mon','pus','fas','pol','por','rus','spa','tgk','tat','tur','tuk','tyv','ukr','uig','uzb','sah']))
COUNTRIES = {
    'Afghanistan':'AF','Australia':'AU','Azerbaijan':'AZ','Belgium':'BE',
    'Canada':'CA','China':'CN','Denmark':'DK','Estonia':'EE','France':'FR',
    'Germany':'DE','Hong Kong':'HK','Hungary':'HU','Italy':'IT','Kazakhstan':'KZ',
    'Kyrgyzstan':'KG','Mongolia':'MN','Netherlands':'NL','Norway':'NO',
    'Pakistan':'PK','Poland':'PL','Russia':'RU','South Korea':'KR',
    'Switzerland':'CH','Tajikistan':'TJ','Türkiye':'TR','Turkmenistan':'TM',
    'UK':'GB','Ukraine':'UA','USA':'US','Uzbekistan':'UZ',
}
COUNTRY_LABELS = {'UK':'United Kingdom','USA':'United States'}
ALIASES = {'Autonomous Republic of Crimea':'Crimea'}
SCOPE = {0:'central_asia',1:'wider_turkic_mongol',2:'diaspora_home_language',3:'diaspora_english',4:'peripheral',5:'uncategorised'}
CHANNELS = {
    'Facebook':('facebook','Facebook','url'), 'YouTube':('youtube','YouTube','url'),
    'TikTok':('tiktok','TikTok','url'), 'Instagram':('instagram','Instagram','url'),
    'Website':('website','Website','url'), 'Email':('email','Email','email'),
    'Phone':('phone','Phone','phone'), 'Telegram':('telegram','Telegram','url'),
}

def text(value):
    return None if value is None or not str(value).strip() else str(value).strip()

def code(value):
    return re.sub(r'[^a-z0-9]+', '_', unicodedata.normalize('NFKD', value).encode('ascii','ignore').decode().lower()).strip('_')

def integer(value):
    if isinstance(value, bool) or value is None or float(value) != int(float(value)):
        raise ValueError('Expected an integer source value')
    return int(float(value))

def place_key(parent, name):
    return 'place_' + hashlib.sha256((str(parent) + '\0' + name).encode()).hexdigest()[:20]

def normalise_url(value):
    parsed = urllib.parse.urlsplit(value)
    if parsed.scheme not in ('http','https') or not parsed.netloc:
        raise ValueError('Expected an absolute HTTP(S) URL')
    return urllib.parse.urlunsplit((parsed.scheme.lower(),parsed.netloc.lower(),parsed.path,parsed.query,parsed.fragment))

def facebook_identity(value):
    parsed = urllib.parse.urlsplit(value)
    query = urllib.parse.parse_qs(parsed.query)
    if parsed.path.rstrip('/') == '/profile.php' and query.get('id'):
        return 'facebook:id:' + query['id'][0]
    return 'facebook:path:' + parsed.path.rstrip('/').lower()

def prepare(raw):
    sheets = raw['sheets']
    result = {'version':1, 'source_sha256':raw['source_sha256'], 'languages':{}, 'places':{},
              'categories':{}, 'channel_types':{}, 'contacts':[], 'duplicates':[], 'warnings':[]}
    def warn(message):
        if message not in result['warnings']: result['warnings'].append(message)
    for row in sheets['Language']['Table 1'][1:]:
        name = text(row[1])
        if not name: continue
        kind = {'Turkic':'family','Unclear':'unresolved'}.get(name,'language')
        iso = LANGUAGES.get(name)
        if kind == 'language' and not iso: raise ValueError('Unmapped language: ' + name)
        result['languages'][name] = {'code':code(name),'name':name,'kind':kind,'iso639_3':iso}
    for row in sheets['Lead Type']['Table 1'][1:]:
        source = text(row[1])
        if not source: continue
        name = 'Videographer' if source == 'Vidographer' else source
        result['categories'][source] = {'code':code(name),'name':name}
    location_rows = sheets['Location']['Table 1'][1:]
    grouping_notes = collections.defaultdict(set)
    for row in location_rows:
        if text(row[1]) and text(row[3]): grouping_notes[text(row[1])].add(text(row[3]))
    def grouping(source):
        name = ALIASES.get(source, source)
        key = 'country_' + COUNTRIES[source] if source in COUNTRIES else place_key(None,name)
        if key not in result['places']:
            parent = None
            if source not in COUNTRIES and 'Russia' in grouping_notes[source]: parent = grouping('Russia')
            result['places'][key] = {'name':COUNTRY_LABELS.get(name,name),
                'kind':'country' if source in COUNTRIES else ('locality' if source=='Dubai' else 'region'),
                'country_code':COUNTRIES.get(source), 'parent':parent,
                'notes':None if source in COUNTRIES else 'Source geographic grouping, not an ISO country. Source notes: ' + '; '.join(sorted(grouping_notes[source]))}
            if source not in COUNTRIES: warn('Non-country source grouping retained: ' + source)
        return key
    def location(country, city):
        parent = grouping(country) if country else None
        if not city: return parent
        key = place_key(parent,city)
        if key not in result['places']:
            kind = 'region' if re.search(r'\b(region|province|oblast|republic)\b',city,re.I) else 'locality'
            result['places'][key] = {'name':city,'kind':kind,'country_code':None,'parent':parent,'notes':None}
        return key
    for row in location_rows:
        country, city = text(row[1]), text(row[2])
        if country: location(country,city)
    for index, (field, (key,name,kind)) in enumerate(CHANNELS.items(),1):
        result['channel_types'][key] = {'code':key,'name':name,'value_kind':kind,'sort_order':index*10}
    table = sheets['Leads']['Table 1']
    if len(table[0]) != 26 or len(set(table[0])) != 26: raise ValueError('Unexpected Leads columns')
    groups = collections.defaultdict(list)
    seen_ids = set()
    for row_number, values in enumerate(table[1:],2):
        if not any(v is not None for v in values): continue
        row = dict(zip(table[0],values))
        lead_id = text(row['ID'])
        if not re.fullmatch(r'SW\d{5}',lead_id or '') or lead_id in seen_ids: raise ValueError('Invalid or repeated SW ID')
        seen_ids.add(lead_id)
        if integer(row['IDtmp']) != int(lead_id[2:]): raise ValueError('Temporary ID contradicts SW ID')
        check = integer(row['Check'])
        if check not in SCOPE: raise ValueError('Unapproved row in Leads: ' + lead_id)
        if text(row['Src Platform']) != 'Facebook': raise ValueError('Unmapped source platform')
        language, category = text(row['Language']), text(row['Lead Type'])
        if language and language not in result['languages']: raise ValueError('Unknown language: ' + language)
        if category and category not in result['categories']: raise ValueError('Unknown category: ' + category)
        date = text(row['Date'])
        if date: date = datetime.datetime.fromisoformat(date).date().isoformat()
        contact = {'lead_id':lead_id,'source_row_number':row_number,
            'source_index':integer(row['Src Idx']), 'source_date':date,
            'legacy_check':check,'workflow_status_code':'approved','scope_tier_code':SCOPE[check],
            'content_fit_code':code(row['Content Fit']) if text(row['Content Fit']) else None,
            'english_gap_code':code(row['English Gap']) if text(row['English Gap']) else None,
            'contactability_code':code(row['Contactability']) if text(row['Contactability']) else None,
            'priority_code':code(row['Lead Priority']) if text(row['Lead Priority']) else None,
            'display_name':html.unescape(text(row['Clean Name']) or text(row['Raw Name']) or ''),
            'raw_name':row['Raw Name'], 'kind':'person' if category == 'Personal' else 'unknown',
            'language':language, 'category':category,
            'place':location(text(row['Country']),text(row['City'])),
            'notes':row['Notes'],'channels':[], 'source_data':row,'review_flags':[]}
        if not contact['display_name']: raise ValueError('Missing name: ' + lead_id)
        if date is None: contact['review_flags'].append('missing_source_date')
        for field,(key,name,kind) in CHANNELS.items():
            value = text(row.get(field))
            if not value: continue
            display = value
            if field in ('YouTube','TikTok'):
                if not re.fullmatch(r'@[A-Za-z0-9_.-]+',value): raise ValueError('Unsupported handle: ' + lead_id)
                value = ('https://www.youtube.com/' if field=='YouTube' else 'https://www.tiktok.com/') + value
            elif field == 'Instagram':
                if not re.fullmatch(r'@?[A-Za-z0-9_.]+',value): raise ValueError('Unsupported Instagram handle: ' + lead_id)
                value = 'https://www.instagram.com/' + value.lstrip('@') + '/'
            elif field == 'Phone':
                digits = re.sub(r'[\s()-]+','',value)
                if not re.fullmatch(r'\+?(?:996|998)[0-9]{9}',digits): raise ValueError('Phone needs manual review: ' + lead_id)
                value = '+' + digits.lstrip('+')
            elif field == 'Email':
                if not re.fullmatch(r'[^\s@]+@[^\s@]+\.[^\s@]+',value): raise ValueError('Email needs manual review: ' + lead_id)
            if kind == 'url': value = normalise_url(value)
            contact['channels'].append({'type':key,'value':value,'display_value':display})
        other, other_type = text(row['Other']), text(row['Other Type'])
        if other:
            if other_type == '2nd Instagram':
                if not re.fullmatch(r'@?[A-Za-z0-9_.]+',other): raise ValueError('Unknown extra Instagram handle')
                contact['channels'].append({'type':'instagram','value':'https://www.instagram.com/'+other.lstrip('@')+'/', 'display_value':other})
            elif other_type == 'Telegram':
                contact['channels'].append({'type':'telegram','value':normalise_url(other),'display_value':other})
            else: raise ValueError('Unmapped Other Type: ' + str(other_type))
        groups[facebook_identity(row['Facebook'])].append(contact)
        result['contacts'].append(contact)
    for identity, contacts in groups.items():
        if len(contacts) > 1:
            fields = ['Clean Name','Raw Name','Language','Country','City','Check','Lead Type','Notes']
            differing = [f for f in fields if len({str(c['source_data'][f]) for c in contacts}) > 1]
            result['duplicates'].append({'identity':identity,'lead_ids':[c['lead_id'] for c in contacts], 'differing_fields':differing})
            for c in contacts: c['review_flags'].append('shared_facebook_identity')
    result['counts'] = {k:len(result[k]) for k in ['contacts','languages','places','categories','channel_types','duplicates']}
    result['counts']['channels'] = sum(len(c['channels']) for c in result['contacts'])
    result['ready_for_import'] = not result['duplicates']
    return result

def review_html(data):
    e = lambda value: html.escape('' if value is None else str(value))
    fields = ['Clean Name','Raw Name','Language','Country','City','Check','Date','Lead Type','Notes']
    by_id = {r['lead_id']:r for r in data['contacts']}
    parts = ['<!doctype html><meta charset="utf-8"><title>Private outreach duplicate review</title>',
        '<style>body{font:16px system-ui;margin:2rem;max-width:1200px}table{border-collapse:collapse;width:100%;margin-bottom:2rem}td,th{border:1px solid #aaa;padding:.5rem;vertical-align:top}th{text-align:left}td{white-space:pre-wrap;overflow-wrap:anywhere}.diff{background:#fff2ce}</style>',
        '<h1>Private outreach duplicate review</h1><p>Leads only. No database import has run. Same Facebook identity is evidence, not permission to merge or discard a public SW ID. Yellow rows differ. Keep source IDs and original names when deciding a survivor.</p>']
    parts.append('<p>Source SHA-256: <code>'+e(data['source_sha256'])+'</code></p>')
    for group in sorted(data['duplicates'],key=lambda g:min(g['lead_ids'])):
        rows = [by_id[k] for k in group['lead_ids']]
        parts.append('<h2>'+e(' / '.join(group['lead_ids']))+'</h2><p><a rel="noreferrer noopener" href="'+e(rows[0]['source_data']['Facebook'])+'">Open shared Facebook profile</a></p>')
        parts.append('<table><tr><th>Source field</th>'+''.join('<th>'+e(c['lead_id'])+'</th>' for c in rows)+'</tr>')
        for field in fields:
            parts.append('<tr'+(' class="diff"' if field in group['differing_fields'] else '')+'><th>'+e(field)+'</th>'+''.join('<td>'+e(c['source_data'][field])+'</td>' for c in rows)+'</tr>')
        parts.append('</table>')
    parts.append('<h2>Other review notes</h2><ul>'+''.join('<li>'+e(w)+'</li>' for w in data['warnings'])+'</ul>')
    return '\n'.join(parts)

def private_write(path, content):
    fd = os.open(path,os.O_CREAT|os.O_TRUNC|os.O_WRONLY,0o600)
    with os.fdopen(fd,'w') as stream: stream.write(content)

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('source'); parser.add_argument('--manifest',required=True); parser.add_argument('--review',required=True)
    args = parser.parse_args()
    with open(args.source) as stream: data = prepare(json.load(stream))
    private_write(args.manifest,json.dumps(data,ensure_ascii=False,indent=2))
    private_write(args.review,review_html(data))
    print(json.dumps(data['counts']))
    print('Ready for import:',data['ready_for_import'])
