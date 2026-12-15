PAGE_BREAK_BEFORE = set()  # let sections flow; keep_with_next holds headings, lists and figures together
import sys, copy, docx
from docx.shared import Pt, RGBColor, Cm, Emu
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
from lxml import etree
src, logo, S, out = sys.argv[1:5]
NAVY, BLUE, INK, MUTED, YEL, LINE, ONNAVY = '0B2A3F','0069A4','10222F','566676','FDDA25','DBE3EB','DCE8F1'
HEAD, BODY = 'Poppins', 'Atkinson Hyperlegible'
d = docx.Document(src)
sec = d.sections[0]
sec.page_width, sec.page_height = Cm(21), Cm(29.7)
sec.left_margin = sec.right_margin = Cm(2.0); sec.top_margin = Cm(3.2); sec.bottom_margin = Cm(2.2)
sec.header_distance = Cm(1.0); sec.footer_distance = Cm(1.0)
def setfont(owner, name):
    owner.font.name = name
    rpr = owner.element.get_or_add_rPr(); rf = rpr.find(qn('w:rFonts'))
    if rf is None: rf = OxmlElement('w:rFonts'); rpr.insert(0, rf)
    for a in ('ascii','hAnsi','cs','eastAsia'): rf.set(qn('w:'+a), name)
    for a in ('asciiTheme','hAnsiTheme','cstheme','eastAsiaTheme'):
        if rf.get(qn('w:'+a)) is not None: del rf.attrib[qn('w:'+a)]
def rgb(h): return RGBColor.from_string(h)
st = d.styles
for n in ('Normal','List Paragraph','Quote'):
    s = st[n]; setfont(s, BODY); s.font.size = Pt(10.5); s.font.color.rgb = rgb(INK)
    s.paragraph_format.line_spacing = 1.2
for n, size, col in (('Heading 1',26,NAVY),('Heading 2',16,NAVY),('Heading 3',12.5,BLUE)):
    s = st[n]; setfont(s, HEAD); s.font.size = Pt(size); s.font.bold = True; s.font.color.rgb = rgb(col)
    s.paragraph_format.space_before = Pt(20 if n=='Heading 2' else 12); s.paragraph_format.space_after = Pt(6)
    s.paragraph_format.keep_with_next = True
for p in d.paragraphs:
    if p.style.name.startswith('Heading'):
        for r in p.runs: r.font.color.rgb = None; r.font.name = None
    if p.text.startswith('Figure ') and ' - ' in p.text:
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        for r in p.runs: r.font.color.rgb = rgb(MUTED); r.font.size = Pt(9.5)
# ---- drawing helpers
def anchor_pic(run, path, width_cm, x_cm, y_cm, rel_h='page', rel_v='page', behind=True):
    run.add_picture(path, width=Cm(width_cm))
    inline = run._r.findall('.//'+qn('wp:inline'))[-1]
    A = OxmlElement('wp:anchor')
    for k,v in dict(distT='0',distB='0',distL='0',distR='0',simplePos='0',relativeHeight='1' if behind else '251659264',behindDoc='1' if behind else '0',locked='1',layoutInCell='1',allowOverlap='1').items(): A.set(k,v)
    sp = OxmlElement('wp:simplePos'); sp.set('x','0'); sp.set('y','0'); A.append(sp)
    for tag, rel, off in (('wp:positionH',rel_h,x_cm),('wp:positionV',rel_v,y_cm)):
        e = OxmlElement(tag); e.set('relativeFrom', rel); o = OxmlElement('wp:posOffset'); o.text = str(int(Cm(off))); e.append(o); A.append(e)
    global _DID
    _DID = globals().get('_DID', 9000) + 1
    for child in list(inline):
        if child.tag == qn('wp:docPr'): child.set('id', str(_DID))
        if child.tag == qn('wp:docPr'): A.append(OxmlElement('wp:wrapNone'))
        A.append(child)
    inline.getparent().replace(inline, A)
def no_borders_table(t):
    tblpr = t._tbl.tblPr; b = tblpr.find(qn('w:tblBorders'))
    if b is not None: tblpr.remove(b)
    b = OxmlElement('w:tblBorders')
    for side in ('top','left','bottom','right','insideH','insideV'):
        e = OxmlElement('w:'+side); e.set(qn('w:val'),'nil'); b.append(e)
    tblpr.append(b)
def shade(cell, fill):
    tcpr = cell._tc.get_or_add_tcPr(); s = OxmlElement('w:shd')
    s.set(qn('w:val'),'clear'); s.set(qn('w:color'),'auto'); s.set(qn('w:fill'),fill); tcpr.append(s)
def cell_margins(cell, top, left, bottom, right):
    tcpr = cell._tc.get_or_add_tcPr(); m = OxmlElement('w:tcMar')
    for side, v in (('top',top),('left',left),('bottom',bottom),('right',right)):
        e = OxmlElement('w:'+side); e.set(qn('w:w'), str(int(v*567))); e.set(qn('w:type'),'dxa'); m.append(e)
    tcpr.append(m)
def pborder(p, side, color, sz, space=4):
    ppr = p._p.get_or_add_pPr(); b = ppr.find(qn('w:pBdr'))
    if b is None: b = OxmlElement('w:pBdr'); ppr.append(b)
    e = OxmlElement('w:'+side)
    for k,v in (('val','single'),('sz',str(sz)),('space',str(space)),('color',color)): e.set(qn('w:'+k), v)
    b.append(e)
# ---- cover: navy shape with yellow ring behind the first page, title as normal text over it
title_p = d.paragraphs[0]; byline_p = d.paragraphs[1]
title = title_p.text
fh = sec.first_page_header.paragraphs[0]; fh.text = ''
from docx.text.paragraph import Paragraph
def new_para_before(ref):
    el = OxmlElement('w:p'); ref._p.addprevious(el); return Paragraph(el, ref._parent)
op = new_para_before(title_p)
op.add_run().add_picture(logo, height=Cm(1.3))
r = op.add_run('   Citizens Advice Bureau of WA'); setfont(r, HEAD); r.font.bold = True; r.font.size = Pt(12); r.font.color.rgb = rgb(YEL)
pos = OxmlElement('w:position'); pos.set(qn('w:val'), '22'); r._r.get_or_add_rPr().append(pos)
op.paragraph_format.space_after = Pt(10)
tp = new_para_before(title_p); tp.style = st['Normal']
lines = ['CABWA Information and Referral Tool', 'System Design and Implementation']
for i, line in enumerate(lines):
    r = tp.add_run(line); setfont(r, HEAD); r.font.size = Pt(22); r.font.bold = True; r.font.color.rgb = rgb('FFFFFF')
    if i == 0: r.add_break()
tp.paragraph_format.space_after = Pt(12); tp.paragraph_format.line_spacing = 1.0
bp = new_para_before(title_p)
r = bp.add_run('Prepared by Tristan Jones, 15/12/2026'); r.font.size = Pt(10.5); r.font.color.rgb = rgb(ONNAVY)
for p_ in (title_p, byline_p): p_._p.getparent().remove(p_._p)
sec.different_first_page_header_footer = True
anchor_pic(fh.add_run(), S+'/band-cover.png', 21.0, 0, 0)
COVER_GAP = True
# ---- tables: fact-sheet style, rules only
for t in d.tables:
    tblpr = t._tbl.tblPr; b = tblpr.find(qn('w:tblBorders'))
    if b is not None: tblpr.remove(b)
    b = OxmlElement('w:tblBorders')
    for side, val, sz, col in (('top','nil',0,LINE),('left','nil',0,LINE),('right','nil',0,LINE),('insideV','nil',0,LINE),('insideH','single',4,LINE),('bottom','single',4,LINE)):
        e = OxmlElement('w:'+side); e.set(qn('w:val'),val)
        if val!='nil': e.set(qn('w:sz'),str(sz)); e.set(qn('w:color'),col)
        b.append(e)
    tblpr.append(b)
    for i,row in enumerate(t.rows):
        trpr = row._tr.get_or_add_trPr(); cs = OxmlElement('w:cantSplit'); trpr.append(cs)
        for cell in row.cells:
            tcpr = cell._tc.get_or_add_tcPr()
            for s in tcpr.findall(qn('w:shd')): tcpr.remove(s)
            if i == 0:
                bd = OxmlElement('w:tcBorders'); e = OxmlElement('w:bottom')
                for k,v in (('val','single'),('sz','12'),('color',NAVY)): e.set(qn('w:'+k), v)
                bd.append(e); tcpr.append(bd)
            for p in cell.paragraphs:
                for r in p.runs:
                    if i == 0: r.font.bold = True; r.font.color.rgb = rgb(NAVY); setfont(r, HEAD); r.font.size = Pt(9.5)
                    elif r.text[:1] in ('✓','✗'):
                        mark, rest = r.text[0], r.text[1:]
                        r.text = mark; r.font.bold = True; r.font.color.rgb = rgb('17663A' if mark == '✓' else 'B3261E')
                        if rest.strip():
                            from docx.text.run import Run
                            nr = copy.deepcopy(r._r); r._r.addnext(nr); R = Run(nr, p)
                            R.text = '  ' + rest.strip(); R.font.bold = False; R.font.color.rgb = rgb(INK)
# ---- table layout: full text width, fixed column widths, cell padding
WIDTHS = {'Feature':[2300,3100,1300,2938], 'CLC Chart column':[3000,6638], 'Item':[3600,2400,3638]}
for t in d.tables:
    first = t.rows[0].cells[0].text
    n = len(t.columns)
    if first in WIDTHS: ws = WIDTHS[first]
    elif first == 'Data':
        ws = [2000,2100,2300,3238] if 'Email' in ''.join(r.cells[0].text for r in t.rows) else [2100,2400,2300,2838]
    else: ws = [9638//n]*n
    tblpr = t._tbl.tblPr
    for tag in ('w:tblW','w:tblLayout','w:tblCellMar','w:tblInd'):
        for e in tblpr.findall(qn(tag)): tblpr.remove(e)
    tw = OxmlElement('w:tblW'); tw.set(qn('w:w'), str(sum(ws))); tw.set(qn('w:type'),'dxa'); tblpr.append(tw)
    ti = OxmlElement('w:tblInd'); ti.set(qn('w:w'),'0'); ti.set(qn('w:type'),'dxa'); tblpr.append(ti)
    tl = OxmlElement('w:tblLayout'); tl.set(qn('w:type'),'fixed'); tblpr.append(tl)
    cm = OxmlElement('w:tblCellMar')
    for side, v in (('top',100),('left',0),('bottom',100),('right',170)):
        e = OxmlElement('w:'+side); e.set(qn('w:w'), str(v)); e.set(qn('w:type'),'dxa'); cm.append(e)
    tblpr.append(cm)
    for gc, w in zip(t._tbl.tblGrid.findall(qn('w:gridCol')), ws): gc.set(qn('w:w'), str(w))
    for i, row in enumerate(t.rows):
        if i == 0:
            trpr = row._tr.get_or_add_trPr()
            if trpr.find(qn('w:tblHeader')) is None: trpr.append(OxmlElement('w:tblHeader'))
        for cell, w in zip(row.cells, ws):
            tcpr = cell._tc.get_or_add_tcPr()
            for e in tcpr.findall(qn('w:tcW')): tcpr.remove(e)
            cw = OxmlElement('w:tcW'); cw.set(qn('w:w'), str(w)); cw.set(qn('w:type'),'dxa'); tcpr.insert(0, cw)
            for para in cell.paragraphs:
                para.paragraph_format.space_before = Pt(0); para.paragraph_format.space_after = Pt(0)
                para.paragraph_format.line_spacing = 1.15
                if i == 0: para.paragraph_format.keep_with_next = True
                for r in para.runs:
                    if i: r.font.size = Pt(9.5)
from docx.text.paragraph import Paragraph
for t in d.tables:
    nxt = t._tbl.getnext()
    if nxt is not None and nxt.tag == qn('w:p'):
        Paragraph(nxt, d._body).paragraph_format.space_before = Pt(10)
# ---- header (pages 2+): light blue band behind, logo on the left, name centred
hdr = sec.header; hp = hdr.paragraphs[0]; hp.text = ''
hp.alignment = WD_ALIGN_PARAGRAPH.CENTER
anchor_pic(hp.add_run(), S+'/band-light.png', 21.0, 0, 0)  # 2.3cm tall
hp.alignment = WD_ALIGN_PARAGRAPH.LEFT
from docx.enum.text import WD_TAB_ALIGNMENT
hp.add_run().add_picture(logo, height=Cm(1.45))
r = hp.add_run('    Citizens Advice Bureau of WA'); setfont(r, HEAD); r.font.bold = True; r.font.size = Pt(14); r.font.color.rgb = rgb(NAVY)
pos = OxmlElement('w:position'); pos.set(qn('w:val'), '26'); r._r.get_or_add_rPr().append(pos)
hp.paragraph_format.tab_stops.add_tab_stop(Cm(17), WD_TAB_ALIGNMENT.RIGHT)
r = hp.add_run('\tInformation and Referral Tool'); setfont(r, BODY); r.font.size = Pt(10); r.font.color.rgb = rgb(MUTED)
pos = OxmlElement('w:position'); pos.set(qn('w:val'), '32'); r._r.get_or_add_rPr().append(pos)
hp.paragraph_format.space_before = Pt(0); hp.paragraph_format.space_after = Pt(0)
sec.header_distance = Cm(0.42)
# ---- side tab on the right edge (pages 2+): the section this page is in, from the Heading 2 above it
def side_tab(para):
    W_, H_, X_, Y_ = Cm(1.25), Cm(7.0), Cm(21 - 0.95), Cm(4.6)
    xml = f'''<w:r xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><mc:AlternateContent><mc:Choice Requires="wps"><w:drawing><wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="251660000" behindDoc="0" locked="1" layoutInCell="1" allowOverlap="1"><wp:simplePos x="0" y="0"/><wp:positionH relativeFrom="page"><wp:posOffset>{int(X_)}</wp:posOffset></wp:positionH><wp:positionV relativeFrom="page"><wp:posOffset>{int(Y_)}</wp:posOffset></wp:positionV><wp:extent cx="{int(W_)}" cy="{int(H_)}"/><wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/><wp:docPr id="9600" name="Section tab"/><wp:cNvGraphicFramePr/><a:graphic><a:graphicData uri="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><wps:wsp><wps:cNvSpPr txBox="1"/><wps:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="{int(W_)}" cy="{int(H_)}"/></a:xfrm><a:prstGeom prst="roundRect"><a:avLst><a:gd name="adj" fmla="val 28000"/></a:avLst></a:prstGeom><a:solidFill><a:srgbClr val="{NAVY}"/></a:solidFill><a:ln><a:noFill/></a:ln></wps:spPr><wps:txbx><w:txbxContent><w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="0" w:line="240" w:lineRule="auto"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii="{HEAD}" w:hAnsi="{HEAD}" w:cs="{HEAD}"/><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:rPr><w:rFonts w:ascii="{HEAD}" w:hAnsi="{HEAD}" w:cs="{HEAD}"/><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="16"/></w:rPr><w:instrText xml:space="preserve"> STYLEREF "Heading 2" </w:instrText></w:r><w:r><w:rPr><w:rFonts w:ascii="{HEAD}" w:hAnsi="{HEAD}" w:cs="{HEAD}"/><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:rPr><w:rFonts w:ascii="{HEAD}" w:hAnsi="{HEAD}" w:cs="{HEAD}"/><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="16"/></w:rPr><w:t>Section</w:t></w:r><w:r><w:rPr><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="end"/></w:r></w:p></w:txbxContent></wps:txbx><wps:bodyPr rot="0" vert="vert" wrap="square" lIns="0" tIns="45720" rIns="0" bIns="45720" anchor="ctr" anchorCtr="0"><a:noAutofit/></wps:bodyPr></wps:wsp></a:graphicData></a:graphic></wp:anchor></w:drawing></mc:Choice><mc:Fallback/></mc:AlternateContent></w:r>'''
    para._p.append(etree.fromstring(xml))
side_tab(hp)
# ---- footers: page number + yellow ring in the bottom right corner on every page
def footer(f, number):
    fp = f.paragraphs[0]; fp.text = ''; fp.alignment = WD_ALIGN_PARAGRAPH.LEFT
    anchor_pic(fp.add_run(), S+'/ring-corner.png', 3.6, 21-3.6, 29.7-3.6)
    if number:
        r = fp.add_run('Page '); r.font.size = Pt(9); r.font.color.rgb = rgb(MUTED)
        r = fp.add_run(); r.font.size = Pt(9); r.font.color.rgb = rgb(MUTED)
        for kind, txt in (('begin',None),(None,'PAGE'),('end',None)):
            if kind: e = OxmlElement('w:fldChar'); e.set(qn('w:fldCharType'), kind)
            else: e = OxmlElement('w:instrText'); e.set(qn('xml:space'),'preserve'); e.text = txt
            r._r.append(e)
footer(sec.footer, True); footer(sec.first_page_footer, False)
# first page header empty, but band must touch the top: shrink by negative space via top margin trick

# ---- contents on page 1, under the cover band; Purpose starts page 2
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.text import WD_TAB_ALIGNMENT, WD_TAB_LEADER
first_h2 = next(p_ for p_ in d.paragraphs if p_.style.name == 'Heading 2')
first_h2.paragraph_format.page_break_before = True
first_h2.paragraph_format.space_before = Pt(0)
try: toc = st['TOC 1']
except KeyError: toc = st.add_style('TOC 1', WD_STYLE_TYPE.PARAGRAPH)
toc.base_style = st['Normal']; setfont(toc, BODY); toc.font.size = Pt(11.5); toc.font.color.rgb = rgb(INK)
toc.paragraph_format.space_before = Pt(0); toc.paragraph_format.space_after = Pt(7)
toc.paragraph_format.tab_stops.add_tab_stop(Cm(17), WD_TAB_ALIGNMENT.RIGHT, WD_TAB_LEADER.DOTS)
toc.element.set(qn('w:styleId'), 'TOC1')
ch = new_para_before(first_h2)
r = ch.add_run('Contents'); setfont(r, HEAD); r.font.bold = True; r.font.size = Pt(16); r.font.color.rgb = rgb(NAVY)
ch.paragraph_format.space_before = Pt(78); ch.paragraph_format.space_after = Pt(12)
tp_ = new_para_before(first_h2); tp_.style = toc
for kind, txt in (('begin',None),(None,' TOC \\o "2-2" \\h \\z \\u '),('separate',None),('text','Contents'),('end',None)):
    r = tp_.add_run(); 
    if kind == 'text': r.text = 'Contents'
    elif kind: 
        e = OxmlElement('w:fldChar'); e.set(qn('w:fldCharType'), kind)
        r._r.append(e)
    else:
        e = OxmlElement('w:instrText'); e.set(qn('xml:space'),'preserve'); e.text = txt; r._r.append(e)
# ---- page flow: keep things that belong together on one page
def is_li(p): return p._p.pPr is not None and p._p.pPr.numPr is not None
def has_pic(p): return bool(p._p.xpath('.//w:drawing'))
body_ps = [p for p in d.paragraphs]
for i, p in enumerate(body_ps):
    nxt = body_ps[i+1] if i+1 < len(body_ps) else None
    pf = p.paragraph_format
    pf.widow_control = True
    if has_pic(p): pf.keep_with_next = True          # picture stays with its caption
    t = p.text.strip()
    if t.endswith(':'): pf.keep_with_next = True      # "Recorded:" stays with its list
    prev = body_ps[i-1] if i else None
    if prev is not None and prev.style.name.startswith('Heading') and p.style.name == 'Normal' and t:
        pf.keep_with_next = True                      # a heading's opening line stays with what follows
    if is_li(p):
        pf.keep_together = True
        if nxt is not None and is_li(nxt): pf.keep_with_next = True   # lists stay whole
# a paragraph right before a table stays with it, and short tables never split
for t_ in d.tables:
    prev = t_._tbl.getprevious()
    if prev is not None and prev.tag == qn('w:p'):
        from docx.text.paragraph import Paragraph
        Paragraph(prev, d._body).paragraph_format.keep_with_next = True
    if len(t_.rows) <= 12:
        for row in t_.rows[:-1]:
            for c in row.cells:
                for cp in c.paragraphs: cp.paragraph_format.keep_with_next = True
# these sections open on a fresh page
for p in d.paragraphs:
    if p.style.name == 'Heading 2' and p.text.strip() in PAGE_BREAK_BEFORE:
        p.paragraph_format.page_break_before = True
        p.paragraph_format.space_before = Pt(0)
# ---- Word is strict about child order in property elements: sort them by the schema
ORDER = {
 'tblPr': 'tblStyle tblpPr tblOverlap bidiVisual tblStyleRowBandSize tblStyleColBandSize tblW jc tblCellSpacing tblInd tblBorders shd tblLayout tblCellMar tblLook tblCaption tblDescription',
 'trPr': 'cnfStyle divId gridBefore gridAfter wBefore wAfter cantSplit trHeight tblHeader tblCellSpacing jc hidden ins del trPrChange',
 'tcPr': 'cnfStyle tcW gridSpan hMerge vMerge tcBorders shd noWrap tcMar textDirection tcFitText vAlign hideMark headers cellIns cellDel cellMerge tcPrChange',
 'pPr': 'pStyle keepNext keepLines pageBreakBefore framePr widowControl numPr suppressLineNumbers pBdr shd tabs suppressAutoHyphens kinsoku wordWrap overflowPunct topLinePunct autoSpaceDE autoSpaceDN bidi adjustRightInd snapToGrid spacing ind contextualSpacing mirrorIndents suppressOverlap jc textDirection textAlignment textboxTightWrap outlineLvl divId cnfStyle rPr sectPr pPrChange',
 'rPr': 'rStyle rFonts b bCs i iCs caps smallCaps strike dstrike outline shadow emboss imprint noProof snapToGrid vanish webHidden color spacing w kern position sz szCs highlight u effect bdr shd fitText vertAlign rtl cs em lang eastAsianLayout specVanish oMath',
 'tcBorders': 'top start left bottom end right insideH insideV tl2br tr2bl',
 'tblBorders': 'top start left bottom end right insideH insideV',
 'pBdr': 'top left bottom right between bar',
 'tcMar': 'top start left bottom end right', 'tblCellMar': 'top start left bottom end right',
}
WNS = '{http://schemas.openxmlformats.org/wordprocessingml/2006/main}'
def sort_part(root):
    for tag, order in ORDER.items():
        idx = {n: i for i, n in enumerate(order.split())}
        for el in root.iter(WNS + tag):
            kids = list(el)
            # keep only the last of duplicate singletons (e.g. two shd)
            seen = {}
            for k in kids: seen[k.tag] = k
            uniq = [k for k in kids if seen[k.tag] is k]
            uniq.sort(key=lambda k: idx.get(k.tag.replace(WNS, ''), 999))
            for k in kids: el.remove(k)
            for k in uniq: el.append(k)
sort_part(d.element)
for rel in d.part.rels.values():
    if 'header' in rel.reltype or 'footer' in rel.reltype:
        sort_part(rel.target_part.element)
# font table fallback to sans serif
from docx.opc.part import Part
from docx.opc.packuri import PackURI
from docx.opc.constants import RELATIONSHIP_TYPE as RT
W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
root = etree.Element(f'{{{W}}}fonts', nsmap={'w': W})
for name in (HEAD, BODY):
    f = etree.SubElement(root, f'{{{W}}}font'); f.set(f'{{{W}}}name', name)
    for tag, val in (('altName','Arial'),('family','swiss'),('pitch','variable')):
        e = etree.SubElement(f, f'{{{W}}}{tag}'); e.set(f'{{{W}}}val', val)
if not any(str(p.partname)=='/word/fontTable.xml' for p in d.part.package.parts):
    ft = Part(PackURI('/word/fontTable.xml'), 'application/vnd.openxmlformats-officedocument.wordprocessingml.fontTable+xml', etree.tostring(root, xml_declaration=True, encoding='UTF-8', standalone=True), d.part.package)
    d.part.relate_to(ft, RT.FONT_TABLE)
d.save(out); print('saved')
