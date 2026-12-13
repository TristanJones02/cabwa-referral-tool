# pdfmake 0.3.16

Builds the client printout and CLC chart PDFs in the browser (assets/pdf.js).
Loaded only when a PDF is made, never on page view.

- Source: https://registry.npmjs.org/pdfmake/-/pdfmake-0.3.16.tgz (file `build/pdfmake.min.js`)
- npm integrity: sha512-wrdckurUpvIl8xcROjIoC1bCN5/t8+sezUR2yeKYqS+QE7HDWFom5acWmWEKZ5V1sIq5k/jCc68qvg+G1qzI/w==
- Licence: MIT (LICENSE, alongside)

To update: download the new tarball from the npm registry, check its
integrity hash against `npm view pdfmake dist.integrity`, copy the same file
over this one, and update the version and hash here. Check the release notes
and advisories first (https://github.com/bpampuch/pdfmake/security).

## fonts/

The theme's own fonts (themes/cabwa/assets/fonts), unpacked from WOFF2 to TTF
with fonttools (`fonttools ttLib.woff2 decompress`), because pdfmake drops
text set in WOFF2. Remake them if the theme's fonts change.
