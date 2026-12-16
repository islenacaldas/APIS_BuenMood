<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

function responder(int $estado, mixed $datos): never {
    http_response_code($estado);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function entero(mixed $valor, int $minimo, string $campo): int {
    if ((!is_int($valor) && !is_string($valor)) ||
        !preg_match('/^(0|[1-9][0-9]*)$/D', (string)$valor) ||
        $valor < $minimo || $valor > 2147483647) {
        responder(422, ['error'=>"El campo $campo debe ser entero entre $minimo y 2147483647."]);
    }
    return (int)$valor;
}

function texto(mixed $valor, int $max, string $campo): string {
    if (!is_string($valor) || trim($valor)==='' || mb_strlen(trim($valor),'UTF-8') > $max) {
        responder(422, ['error'=>"El campo $campo requiere entre 1 y $max caracteres."]);
    }
    return trim($valor);
}

$metodo = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? entero($_GET['id'],1,'id') : null;
$permitidos = $id === null ? ['GET','POST'] : ['GET','PUT','DELETE'];
if (!in_array($metodo,$permitidos,true)) {
    header('Allow: '.implode(', ',$permitidos));
    responder(405,['error'=>'Método no permitido para esta ruta.']);
}
if (in_array($metodo,['POST','PUT'],true)) {
    if (strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        responder(415,['error'=>'Se requiere application/json.']);
    }
    try {
        $p = json_decode(file_get_contents('php://input'),false,32,JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        responder(400,['error'=>'JSON mal formado.']);
    }
    if (!is_object($p) || array_diff(array_keys((array)$p),['nombre','descripcion','precio','stock'])) {
        responder(422,['error'=>'Envíe solo nombre, descripcion, precio y stock.']);
    }
    $valores = [texto($p->nombre ?? null,100,'nombre'),texto($p->descripcion ?? null,200,'descripcion'),
                entero($p->precio ?? null,1,'precio'),entero($p->stock ?? null,0,'stock')];
}

try {
    $origen = getenv('BM_SOCKET') ? 'unix_socket='.getenv('BM_SOCKET') : 'host=127.0.0.1;port=3306';
    $db = new PDO("mysql:$origen;dbname=buenmood_ev03;charset=utf8mb4",getenv('BM_USER') ?: 'root',
                  getenv('BM_PASS') ?: '',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    if ($metodo==='GET' && $id===null) {
        responder(200,$db->query('SELECT * FROM producto ORDER BY idProducto')->fetchAll());
    }
    // Bloquear el registro durante la modificación evita perderlo entre consulta y escritura.
    $db->beginTransaction();
    $consulta = $db->prepare('SELECT * FROM producto WHERE idProducto=? FOR UPDATE');
    if ($metodo==='POST') {
        $db->prepare('INSERT INTO producto(nombre,descripcion,precio,stock) VALUES(?,?,?,?)')->execute($valores);
        $id = (int)$db->lastInsertId();
        header("Location: productos.php?id=$id");
    } else {
        $consulta->execute([$id]);
        if (!$consulta->fetch()) {
            $db->rollBack();
            responder(404,['error'=>'Producto no encontrado.']);
        }
        if ($metodo==='DELETE') {
            $db->prepare('DELETE FROM producto WHERE idProducto=?')->execute([$id]);
            $db->commit();
            responder(200,['eliminado'=>$id]);
        }
        if ($metodo==='PUT') {
            $db->prepare('UPDATE producto SET nombre=?,descripcion=?,precio=?,stock=? WHERE idProducto=?')
               ->execute([...$valores,$id]);
        }
    }
    $consulta->execute([$id]);
    $producto = $consulta->fetch();
    $db->commit();
    responder($metodo==='POST' ? 201 : 200,$producto);
} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ($e->getCode()==='23000') responder(409,['error'=>'Conflicto de integridad.']);
    responder(500,['error'=>'Revise la conexión y la instalación de base.sql.']);
}
