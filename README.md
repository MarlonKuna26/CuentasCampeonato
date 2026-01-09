# 🏆 Sistema de Gestión de Campeonato de Fútbol

Una aplicación web completa desarrollada en **PHP + MySQL + HTML + CSS + JavaScript** para gestionar el dinero y movimientos financieros de un campeonato de fútbol.

## 📋 Características Principales

### ✨ Funcionalidades
- **Gestión de Equipos**: Agregar, editar, eliminar y listar equipos
- **Control de Semanas**: Crear semanas del campeonato y establecer la semana activa
- **Movimientos Financieros**: Registrar ingresos y deudas con comprobantes de imagen
- **Resúmenes Automáticos**: Cálculos en tiempo real de ingresos, deudas y saldos
- **Historial por Equipo**: Estado financiero completo de cada equipo
- **Interfaz Responsive**: Diseño moderno que se adapta a dispositivos móviles
- **Subida de Imágenes**: Comprobantes en formato JPG/PNG
- **Exportación**: Imprimir y exportar datos a CSV

### 💻 Tecnologías Utilizadas
- **Backend**: PHP 7.4+ (sin frameworks)
- **Base de Datos**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Servidor**: Apache (XAMPP)

## 🚀 Instalación en XAMPP

### Prerrequisitos
- **XAMPP** instalado (Apache + MySQL + PHP)
- Navegador web moderno
- **Visual Studio Code** (recomendado)

### Paso 1: Preparar XAMPP
1. Inicia **XAMPP Control Panel**
2. Activa los servicios:
   - ✅ **Apache** 
   - ✅ **MySQL**
3. Verifica que estén funcionando (botones en verde)

### Paso 2: Instalar la Aplicación
1. **Copia todos los archivos** del proyecto a la carpeta:
   ```
   C:\xampp\htdocs\CuentasCampeonato\
   ```

2. **Estructura final debe quedar así:**
   ```
   C:\xampp\htdocs\CuentasCampeonato\
   ├── index.php
   ├── db.php
   ├── equipos.php
   ├── semanas.php
   ├── movimientos.php
   ├── resumen.php
   ├── historial.php
   ├── database.sql
   ├── uploads/
   └── README.md
   ```

### Paso 3: Crear Base de Datos
1. Abre tu navegador y ve a: **http://localhost/phpmyadmin**
2. Crea una nueva base de datos:
   - Nombre: `campeonato_futbol`
   - Collation: `utf8mb4_general_ci`
3. Selecciona la base de datos creada
4. Ve a la pestaña **"Importar"**
5. Selecciona el archivo `database.sql`
6. Haz clic en **"Continuar"**

### Paso 4: Configurar Conexión
1. Abre el archivo `db.php` en tu editor
2. Verifica la configuración (por defecto para XAMPP):
   ```php
   $host = "localhost";
   $username = "root";
   $password = "";
   $database = "campeonato_futbol";
   $port = 3306;
   ```

### Paso 5: Probar la Aplicación
1. Abre tu navegador
2. Ve a: **http://localhost/CuentasCampeonato**
3. Deberías ver el dashboard principal

## 📁 Estructura del Proyecto

```
CuentasCampeonato/
├── 📄 index.php          # Página principal con dashboard
├── 🔧 db.php             # Configuración de base de datos
├── 👥 equipos.php        # Gestión de equipos (CRUD)
├── 📅 semanas.php        # Gestión de semanas del campeonato
├── 💰 movimientos.php    # Registro de movimientos financieros
├── 💳 deudas.php         # Control detallado de deudas por equipo
├── 📊 resumen.php        # Resúmenes y reportes por semana
├── 📋 historial.php      # Historial financiero por equipo
├── 💾 database.sql       # Script de creación de BD y datos ejemplo
├── 📁 uploads/           # Carpeta para almacenar imágenes
└── 📖 README.md          # Este archivo de documentación
```

## 🗄️ Base de Datos

### Tablas Principales
- **equipos**: Información de los equipos del campeonato
- **semanas**: Semanas del campeonato con fechas
- **movimientos**: Registro de ingresos y deudas con comprobantes

### Diagrama de Relaciones
```
equipos (1) -----> (*) movimientos (*) <----- (1) semanas
```

## 🎯 Guía de Uso

### 1️⃣ **Configuración Inicial**
1. **Registrar Equipos**: Ve a la sección "Equipos" y agrega todos los equipos participantes
2. **Crear Semanas**: En "Semanas", crea las semanas del campeonato (Semana 1, 2, 3...)
3. **Activar Semana**: Selecciona la semana actual como "activa"

### 2️⃣ **Registro de Movimientos**
1. Ve a la sección **"Movimientos"**
2. Selecciona la semana correspondiente
3. Elige el equipo
4. Marca si es **INGRESO** o **DEUDA**
5. Escribe el concepto (ej: "Arbitraje jornada 7")
6. Ingresa el monto
7. Sube una imagen como comprobante (opcional)
8. Guarda el movimiento

### 3️⃣ **Consultar Información**
- **Control de Deudas**: Ve claramente quién te debe, cuánto y de qué semana
- **Resumen**: Ve los totales por semana y exporta reportes  
- **Historial**: Consulta el estado financiero de cada equipo
- **Dashboard**: Obtén una vista general de todo el campeonato

### 💡 **Conceptos Clave del Sistema**
- **DEUDA**: Cuando registras una "DEUDA", significa que alguien te debe dinero (tarjetas, multas, cuotas)
- **INGRESO**: Cuando registras un "INGRESO", significa que alguien te pagó  
- **Saldo**: La diferencia entre lo que deben y lo que han pagado
  - **Saldo Positivo**: Te deben dinero
  - **Saldo Negativo**: Están al día o tienen crédito

## 🎨 Características de Diseño

### Interfaz Moderna
- **Gradientes**: Fondo atractivo con degradados
- **Cards**: Información organizada en tarjetas elegantes
- **Responsive**: Se adapta a móviles, tablets y escritorio
- **Colores Intuitivos**: Verde para ingresos, rojo para deudas
- **Animaciones**: Transiciones suaves y efectos hover

### Usabilidad
- **Navegación Clara**: Menú principal siempre visible
- **Confirmaciones**: Modales para acciones importantes
- **Validaciones**: Formularios con validación en tiempo real
- **Mensajes**: Notificaciones de éxito y error
- **Autocompletado**: Sugerencias en campos de texto

## 🔧 Configuración Avanzada

### Cambiar Configuración de BD
Si necesitas usar credenciales diferentes, edita `db.php`:
```php
$host = "tu_servidor";      // Servidor MySQL
$username = "tu_usuario";   // Usuario de BD
$password = "tu_contraseña"; // Contraseña
$database = "tu_bd";        // Nombre de BD
$port = 3306;              // Puerto MySQL
```

### Configurar Subida de Imágenes
En `db.php` puedes modificar:
```php
$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg']; // Tipos permitidos
$maxSize = 5 * 1024 * 1024; // Tamaño máximo (5MB)
```

### Personalizar Rutas
Para cambiar la carpeta de uploads, modifica:
```php
$uploadDir = 'uploads/'; // Carpeta de destino
```

## 📱 Compatibilidad

### Navegadores Soportados
- ✅ Chrome 70+
- ✅ Firefox 65+
- ✅ Safari 12+
- ✅ Edge 18+

### Dispositivos
- 📱 **Móviles**: iPhone, Android
- 📲 **Tablets**: iPad, Android tablets
- 💻 **Escritorio**: Windows, Mac, Linux

### Resoluciones
- Desde **320px** (móviles pequeños) hasta **1920px+** (pantallas grandes)

## 🛠️ Solución de Problemas

### Error: "No se puede conectar a la base de datos"
1. Verifica que MySQL esté activo en XAMPP
2. Confirma las credenciales en `db.php`
3. Asegúrate de que la base de datos `campeonato_futbol` exista

### Error: "Call to undefined function"
1. Verifica que PHP esté habilitado en Apache
2. Comprueba la versión de PHP (requiere 7.4+)

### Las imágenes no se suben
1. Verifica que la carpeta `uploads/` tenga permisos de escritura
2. Confirma que el archivo no exceda el tamaño máximo (5MB)
3. Solo se permiten formatos JPG, JPEG y PNG

### La página se ve mal en móviles
1. Asegúrate de que todos los archivos CSS estén cargando
2. Verifica que el viewport esté configurado correctamente

## 📊 Datos de Ejemplo

La aplicación incluye datos de ejemplo para que puedas probar inmediatamente:
- **5 equipos** de muestra
- **4 semanas** del campeonato
- **Movimientos** de ejemplo con diferentes tipos

## 🔒 Seguridad

### Medidas Implementadas
- **Validación de entrada**: Todos los formularios validan datos
- **Sanitización**: Protección contra XSS e inyección SQL
- **Restricción de archivos**: Solo imágenes permitidas
- **Límites de tamaño**: Máximo 5MB por imagen

### Recomendaciones
- Usa HTTPS en producción
- Configura copias de seguridad automáticas
- Restringe acceso a carpetas sensibles

## 🚀 Extensiones Futuras

### Funcionalidades Adicionales (Próximas Versiones)
- 📄 **Exportación PDF**: Generar reportes en PDF
- 📧 **Notificaciones**: Envío de recordatorios por email
- 👤 **Usuarios**: Sistema de autenticación
- 📈 **Gráficos**: Visualización de datos con charts
- 🔄 **Backup**: Respaldos automáticos de la BD

## 📞 Soporte

### ¿Necesitas Ayuda?
Si encuentras algún problema o tienes sugerencias:

1. **Revisa este README** completo
2. **Verifica la configuración** de XAMPP y PHP
3. **Consulta los logs** de error de Apache
4. **Verifica permisos** de carpetas y archivos

### Información Técnica
- **Versión**: 1.0.0
- **Licencia**: Uso libre
- **Última actualización**: Diciembre 2024
- **Compatibilidad**: PHP 7.4+ / MySQL 5.7+

## ✅ Lista de Verificación Final

Antes de usar la aplicación, asegúrate de que:

- [ ] XAMPP esté instalado y funcionando
- [ ] Apache y MySQL estén activos
- [ ] Los archivos estén en `C:\xampp\htdocs\CuentasCampeonato\`
- [ ] La base de datos `campeonato_futbol` esté creada
- [ ] El archivo `database.sql` se haya importado correctamente
- [ ] La aplicación cargue en `http://localhost/CuentasCampeonato`
- [ ] Puedas ver el dashboard con datos de ejemplo
- [ ] La carpeta `uploads/` exista y tenga permisos

## 🎉 ¡Listo para Usar!

Una vez completada la instalación, tu sistema estará funcionando completamente. Puedes empezar a:

1. **Gestionar tus equipos reales**
2. **Crear las semanas de tu campeonato**
3. **Registrar los movimientos financieros**
4. **Consultar resúmenes y estadísticas**
5. **Llevar control exacto del dinero**

**¡Disfruta de tu nuevo sistema de gestión deportiva!** ⚽💰📊