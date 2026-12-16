# Buen Mood · Servicios web del catálogo
Islena Yurleny Caldas Hernández · ADSO 3186666 · GA7-220501096-AA5-EV03

## Instalación en XAMPP
1. Descomprima el ZIP. Copie la carpeta BuenMood en C:\xampp\htdocs en Windows o en /Applications/XAMPP/xamppfiles/htdocs en macOS. Utilice PHP 8.2 con pdo_mysql y mbstring.
2. Inicie Apache y MySQL. En http://localhost/phpmyadmin importe base.sql. Crea la base independiente buenmood_ev03 y una camiseta de ejemplo si la tabla está vacía.
3. La configuración local predeterminada usa 127.0.0.1, puerto 3306, usuario root sin clave. Si su instalación es distinta, configure BM_USER y BM_PASS en el entorno de PHP y reinicie Apache. Para un socket local puede definir BM_SOCKET.
4. Abra http://localhost/BuenMood/productos.php y compruebe que recibe una lista JSON. Abra Documentacion.html para consultar los servicios.
5. Importe BuenMood.postman_collection.json en Postman y ejecute en orden. La petición de registro guarda el ID de prueba para las siguientes operaciones. Si Apache usa otro puerto, cambie la variable base de la colección.
6. Como alternativa, ejecute en esta carpeta con Python 3.9 o posterior «python pruebas.py» (en macOS, «python3 pruebas.py»). Puede pasar como argumento la URL completa de productos.php. resultados.txt corresponde a la ejecución HTTP local con PHP 8.2.4 y MariaDB 10.4.28.

Uso académico local. No exponga el servidor a Internet. El ejercicio se concentra en la gestión de productos y no incluye autenticación ni datos de clientes.
