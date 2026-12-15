# Branded Word copy of the System Design doc

1. Export the doc's tab as .docx (A4) to `raw.docx`.
2. `python3 -m venv venv && venv/bin/pip install python-docx pillow lxml`
3. `venv/bin/python docs/build/brand-docx.py raw.docx themes/cabwa/assets/images/cab-logo.png docs/build built.docx`
4. Open `built.docx` in Word, update the table of contents, save as .docx and PDF into `docs/`.

The PNGs here (rings and bands) are read by the script; `rings.py` remakes the ring images.
