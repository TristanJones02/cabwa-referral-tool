from PIL import Image, ImageDraw
import sys
out=sys.argv[1]; PX=200  # pixels per cm
def ring(wcm,hcm,cxcm,cycm,rcm,lw,path):
    K=3; w,h=int(wcm*PX),int(hcm*PX)
    im=Image.new('RGBA',(w*K,h*K),(0,0,0,0)); dr=ImageDraw.Draw(im)
    cx,cy,r=cxcm*PX*K,cycm*PX*K,rcm*PX*K
    dr.ellipse([cx-r,cy-r,cx+r,cy+r],outline=(253,218,37,255),width=int(lw*K))
    im.resize((w,h),Image.LANCZOS).save(path)
# page corner: quarter ring centred on the page corner
ring(3.6,3.6,3.6,3.6,3.3,9,out+'/ring-corner.png')
# band: canvas covers x 15..21cm, y 0..6.4cm of the page; ring centred off the bottom right
ring(6,6.4,7.2,7.6,4.6,10,out+'/ring-band.png')
