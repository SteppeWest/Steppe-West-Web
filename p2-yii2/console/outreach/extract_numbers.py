"""Read a Numbers workbook into private typed JSON, without changing the source.

Requires the optional numbers-parser Python package on the preparation machine.
This is not a PHP application dependency and does not upload workbook contents.
"""
import argparse
import datetime
import hashlib
import json
import os

from numbers_parser import Document

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('source')
parser.add_argument('output')
args = parser.parse_args()
with open(args.source,'rb') as stream:
    source_hash = hashlib.sha256(stream.read()).hexdigest()
document = Document(args.source)
data = {'source_sha256':source_hash,'sheets':{}}
for sheet in document.sheets:
    data['sheets'][sheet.name] = {table.name:table.rows(values_only=True) for table in sheet.tables}
with open(args.source,'rb') as stream:
    if hashlib.sha256(stream.read()).hexdigest() != source_hash:
        raise RuntimeError('Workbook changed during extraction; rerun from a saved version.')
fd = os.open(args.output,os.O_CREAT|os.O_TRUNC|os.O_WRONLY,0o600)
with os.fdopen(fd,'w') as stream:
    json.dump(data,stream,ensure_ascii=False,default=lambda value:
        value.isoformat() if isinstance(value,(datetime.date,datetime.datetime)) else str(value))
print('Private extraction completed; source SHA-256:',source_hash)
