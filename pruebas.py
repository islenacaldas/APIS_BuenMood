"""Pruebas HTTP. Se modifica exclusivamente el producto creado durante la ejecución."""
import json, sys
from urllib.request import Request, urlopen
from urllib.error import HTTPError
url = sys.argv[1] if len(sys.argv)>1 else 'http://localhost/BuenMood/productos.php'
def probar(caso, metodo, codigo, ruta='', cuerpo=None, tipo='application/json'):
    data = cuerpo if isinstance(cuerpo,bytes) else json.dumps(cuerpo).encode() if cuerpo else None
    try:
        r = urlopen(Request(url+ruta,data,{'Content-Type':tipo},method=metodo),timeout=8)
    except HTTPError as error:
        r = error
    resultado=json.load(r)
    assert r.status==codigo and r.headers.get_content_type()=='application/json',resultado
    print(f'{metodo:6} {r.status}   {caso}   {json.dumps(resultado,ensure_ascii=False)}')
    return resultado

p=dict(nombre='Pantalón deportivo',descripcion='Negro, talla L',precio=89000,stock=5)
assert isinstance(probar('Catálogo','GET',200),list)
nuevo=probar('Registro','POST',201,'',p)
i=nuevo['idProducto']
ruta='?id='+str(i)
assert probar('Consulta individual','GET',200,ruta)==dict(p,idProducto=i)
probar('Stock negativo','PUT',422,ruta,dict(p,stock=-1))
probar('Precio cero','POST',422,'',dict(p,precio=0))
probar('Nombre vacío','POST',422,'',dict(p,nombre='  '))
probar('Stock decimal','POST',422,'',dict(p,stock=1.2))
probar('Sin descripción','POST',422,'',{'nombre':'A'})
probar('ID inválido','GET',422,'?id=0')
probar('JSON incompleto','POST',400,'',b'{')
probar('Formato incorrecto','POST',415,'',p,'text/plain')
probar('Borrado sin ID','DELETE',405)
assert probar('Registro intacto','GET',200,ruta)==nuevo
p['stock']=0
assert probar('Agotado','PUT',200,ruta,p)==dict(p,idProducto=i)
assert probar('Verificar cambio','GET',200,ruta)['stock']==0
assert probar('Eliminar','DELETE',200,ruta)=={'eliminado':i}
probar('Confirmar baja','GET',404,ruta)
print('17 pruebas superadas.')
