"""Fictitious-only tests for the read-only outreach normaliser."""
import copy
import unittest
from prepare import prepare, review_html

HEADERS = ['ID','IDtmp','Src Idx','Date','Check','Src Platform','Lead Type','Content Fit','English Gap','Contactability','Lead Priority','Clean Name','Raw Name','Language','Country','City','Facebook','YouTube','TikTok','Instagram','Website','Email','Phone','Other','Other Type','Notes']

def fixture():
    row = dict.fromkeys(HEADERS)
    row.update({'ID':'SW00001','IDtmp':1.0,'Src Idx':42.0,'Date':'2026-01-02T00:00:00',
        'Check':0.0,'Src Platform':'Facebook','Lead Type':'Personal','Clean Name':'Demo &amp; Example',
        'Raw Name':'Demo &amp; Example','Language':'English','Country':'Australia','City':'Demo City',
        'Facebook':'https://www.facebook.com/example','YouTube':'@example','Instagram':'example',
        'Phone':'998 90 123 45 67'})
    return {'source_sha256':'a'*64,'sheets':{
        'Leads':{'Table 1':[HEADERS,[row[h] for h in HEADERS]]},
        'Language':{'Table 1':[[None,'Language',None],[None,'English',None],[None,'Turkic',None],[None,'Unclear',None]]},
        'Lead Type':{'Table 1':[[None,'Lead Type',None],[None,'Personal',None],[None,'Vidographer',None]]},
        'Location':{'Table 1':[[None,'Country','City','Note',None],[None,'Australia','Demo City',None,None]]},
        'Facebook':{'Table 1':[['Ignored raw sheet'],['Do not import']]},
    }}

class NormalisationTest(unittest.TestCase):
    def test_typed_identity_and_channels(self):
        data = prepare(fixture()); contact = data['contacts'][0]
        self.assertEqual(contact['lead_id'],'SW00001')
        self.assertEqual(contact['source_index'],42)
        self.assertEqual(contact['source_date'],'2026-01-02')
        self.assertEqual(contact['display_name'],'Demo & Example')
        self.assertEqual(contact['raw_name'],'Demo &amp; Example')
        self.assertEqual(contact['scope_tier_code'],'central_asia')
        self.assertEqual(contact['channels'][-1]['value'],'+998901234567')
        self.assertTrue(data['ready_for_import'])
        self.assertEqual(data['counts']['contacts'],1)
    def test_all_reference_entries_retained(self):
        data = prepare(fixture())
        self.assertEqual(data['languages']['Turkic']['kind'],'family')
        self.assertIsNone(data['languages']['Turkic']['iso639_3'])
        self.assertEqual(data['languages']['Unclear']['kind'],'unresolved')
        self.assertEqual(data['categories']['Vidographer']['name'],'Videographer')
    def test_duplicate_blocks_import(self):
        raw = fixture(); row = copy.deepcopy(raw['sheets']['Leads']['Table 1'][1])
        row[0]='SW00002';row[1]=2;row[2]=43
        raw['sheets']['Leads']['Table 1'].append(row)
        data = prepare(raw)
        self.assertEqual(len(data['duplicates']),1)
        self.assertFalse(data['ready_for_import'])
        self.assertEqual(data['counts']['contacts'],2)
    def test_missing_date_preserved(self):
        raw = fixture();raw['sheets']['Leads']['Table 1'][1][3]=None
        contact = prepare(raw)['contacts'][0]
        self.assertIsNone(contact['source_date'])
        self.assertIn('missing_source_date',contact['review_flags'])
    def test_unapproved_and_unmapped_rejected(self):
        for field,value in [('Check',7),('Language','Invented'),('Phone','local number')]:
            raw = fixture();raw['sheets']['Leads']['Table 1'][1][HEADERS.index(field)]=value
            with self.assertRaises(ValueError):prepare(raw)
    def test_review_escapes_source(self):
        raw = fixture();row=copy.deepcopy(raw['sheets']['Leads']['Table 1'][1]);row[0]='SW00002';row[1]=2
        row[11]='<script>bad</script>';raw['sheets']['Leads']['Table 1'].append(row)
        rendered=review_html(prepare(raw))
        self.assertNotIn('<script>',rendered)
        self.assertIn('&lt;script&gt;',rendered)

if __name__ == '__main__':unittest.main()
