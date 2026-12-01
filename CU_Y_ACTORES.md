# Documentación de Actores y Casos de Uso — Cinemax Plus

Este documento complementa el `README.md` principal, detallando los actores del sistema, los tipos de usuarios y los casos de uso funcionales identificados a partir de la arquitectura del proyecto (`Cinemax_Plus_Pruebas`).

## 1. Actores y Usuarios del Sistema

### 1.1. Visitante (Usuario no autenticado)

* **Descripción:** Persona que accede a la plataforma sin haber iniciado sesión.

* **Alcance:** Puede visualizar la página de inicio (`index.php`), consultar información de contacto (`contactanos.php`), explorar los planes disponibles (`membresia.php`), registrarse en la plataforma (`registro.php`) o iniciar sesión (`login.php`).

### 1.2. Usuario Registrado / Suscriptor (Cliente)

* **Descripción:** Usuario que cuenta con credenciales válidas y ha iniciado sesión en el sistema.

* **Alcance:** Tiene acceso completo a la gestión de su perfil y avatares (`usuarios.php`), contratación o renovación de membresías (`membresia.php`, `pago.php`), exploración del catálogo (`repertorio.php`), reproducción de contenido (`reproductor.php`), gestión de listas personales (`favoritos.php`, `VerDespuesDAO.php`) y consulta de sus propios reportes de actividad y cuenta (`reporte_avance.php`, `reporte_cuenta.php`).

### 1.3. Administrador / Sistema de Gestión (implícito en BD y Reportes)

* **Descripción:** Rol encargado de la administración de la base de datos (`database_mariadb.sql`), mantenimiento del catálogo de contenidos (`ContenidoDAO.php`) y supervisión de reportes generales (`ReporteDAO.php`).

* **Alcance:** Gestión técnica de registros, planes de membresía y disponibilidad del contenido multimedia.

### 1.4. Pasarela de Pago (Actor Secundario / Sistema Externo Simulado)

* **Descripción:** Módulo encargado de validar y procesar la información de tarjetas y transacciones (`pago.php`, `TarjetaUtil.php`).

* **Alcance:** Recibe los datos de pago del suscriptor, valida el formato/seguridad de la tarjeta y confirma la activación de la membresía.

## 2. Casos de Uso Principales

### Módulo de Acceso y Gestión de Cuenta

#### **CU-01: Registro de Usuario**

* **Actor Principal:** Visitante.

* **Archivos relacionados:** `registro.php`, `PasswordUtil.php`, `ConexionDB.php`.

* **Descripción:** Permite a un visitante crear una nueva cuenta en Cinemax Plus ingresando sus datos personales y contraseña (la cual es procesada de forma segura mediante `PasswordUtil.php`).

* **Flujo básico:**
  1. El visitante accede a `registro.php`.
  2. Completa el formulario de registro con sus datos personales y contraseña.
  3. El sistema valida los datos, encripta la contraseña mediante `PasswordUtil.php` y almacena el nuevo usuario en MariaDB.
  4. El sistema confirma el registro exitoso y redirige al usuario para iniciar sesión.

* **Flujos alternos:**
  * **A1 (Correo o usuario ya existente):** Si el correo ingresado ya está registrado en la base de datos, el sistema muestra un mensaje de error y solicita utilizar otro correo.
  * **A2 (Datos inválidos o campos incompletos):** Si algún campo obligatorio está vacío o no cumple con el formato requerido, el sistema detiene el registro e indica los campos a corregir.

#### **CU-02: Inicio y Cierre de Sesión**

* **Actor Principal:** Visitante / Usuario Registrado.

* **Archivos relacionados:** `login.php`, `logout.php`, `bootstrap.php`.

* **Descripción:** Permite autenticar al usuario para acceder a las funciones privadas o cerrar su sesión activa de forma segura.

* **Flujo básico:**
  1. El visitante accede a `login.php` e ingresa sus credenciales (correo/usuario y contraseña).
  2. El sistema verifica las credenciales contra la base de datos.
  3. Si son válidas, `bootstrap.php` inicia la sesión del usuario y lo redirige al catálogo o página principal.
  4. Para salir, el usuario selecciona cerrar sesión (`logout.php`), destruyendo la sesión activa y redirigiendo al inicio.

* **Flujos alternos:**
  * **A1 (Credenciales incorrectas):** Si el usuario o la contraseña no coinciden, el sistema deniega el acceso y muestra un mensaje de error en `login.php`.
  * **A2 (Sesión expirada):** Si el usuario intenta acceder a una ruta privada sin una sesión activa, el sistema lo redirige automáticamente a `login.php`.

#### **CU-03: Gestión de Perfil y Selección de Avatar**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `usuarios.php`, `img/avatars/`.

* **Descripción:** Permite al usuario visualizar y actualizar su información de perfil, incluyendo la selección o cambio de su imagen de avatar (ej. Gumball, Shrek, Spiderman, SpongeBob, KanyeBear).

* **Flujo básico:**
  1. El usuario autenticado accede a `usuarios.php`.
  2. El sistema muestra sus datos actuales y la galería de avatares disponibles en `img/avatars/`.
  3. El usuario modifica su información personal o selecciona un nuevo avatar.
  4. El usuario guarda los cambios y el sistema actualiza el registro en la base de datos, confirmando la actualización.

* **Flujos alternos:**
  * **A1 (Error al actualizar datos):** Si ocurre un fallo de validación o de conexión con la base de datos, el sistema mantiene los datos anteriores y notifica el error al usuario.

### Módulo de Membresías y Pagos

#### **CU-04: Consulta de Planes de Membresía**

* **Actor Principal:** Visitante / Usuario Registrado.

* **Archivos relacionados:** `membresia.php`, `MembresiaDAO.php`.

* **Descripción:** Muestra los diferentes niveles o planes de suscripción disponibles, sus beneficios y costos.

* **Flujo básico:**
  1. El usuario accede a `membresia.php`.
  2. `MembresiaDAO.php` consulta los planes activos en la base de datos.
  3. El sistema despliega las tarjetas con los detalles, beneficios y precios de cada plan.

* **Flujos alternos:**
  * **A1 (Sin planes disponibles):** Si no hay planes configurados o hay un error de lectura en `MembresiaDAO.php`, el sistema muestra un mensaje informativo indicando que los planes no están disponibles temporalmente.

#### **CU-05: Procesamiento de Pago de Suscripción**

* **Actor Principal:** Usuario Registrado.

* **Actor Secundario:** Pasarela de Pago (`TarjetaUtil.php`).

* **Archivos relacionados:** `pago.php`, `MembresiaDAO.php`, `TarjetaUtil.php`.

* **Descripción:** Permite al usuario ingresar los datos de su tarjeta para adquirir o renovar una membresía.

* **Flujo básico:**
  1. El usuario selecciona un plan y accede a `pago.php`.
  2. Ingresa los datos de su método de pago (número de tarjeta, fecha de expiración, CVV).
  3. `TarjetaUtil.php` valida el formato y la seguridad de la información de la tarjeta.
  4. `MembresiaDAO.php` registra el pago, actualiza el estado de la suscripción del usuario y muestra la confirmación.

* **Flujos alternos:**
  * **A1 (Tarjeta inválida o rechazada):** Si `TarjetaUtil.php` detecta un formato incorrecto o una tarjeta vencida, el sistema cancela la transacción y solicita verificar los datos.
  * **A2 (Usuario no autenticado):** Si un visitante intenta acceder a `pago.php`, el sistema lo redirige a `login.php` antes de permitirle continuar.

### Módulo de Catálogo y Reproducción

#### **CU-06: Exploración del Repertorio**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `repertorio.php`, `ContenidoDAO.php`.

* **Descripción:** Permite navegar, buscar y filtrar las películas o series disponibles en el catálogo de la plataforma.

* **Flujo básico:**
  1. El usuario accede a `repertorio.php`.
  2. `ContenidoDAO.php` obtiene el listado de películas y series disponibles.
  3. El usuario navega por el catálogo o aplica filtros/búsquedas por título o categoría.
  4. El sistema muestra los títulos coincidentes con sus respectivas portadas y detalles.

* **Flujos alternos:**
  * **A1 (Sin resultados):** Si la búsqueda o filtro no arroja coincidencias, el sistema muestra un mensaje indicando que no se encontraron títulos para ese criterio.

#### **CU-07: Reproducción de Contenido y Registro de Progreso**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `reproductor.php`, `ProgresoDAO.php`, `ContenidoDAO.php`.

* **Descripción:** Permite visualizar el contenido multimedia seleccionado y guarda automáticamente el avance de visualización.

* **Flujo básico:**
  1. El usuario selecciona un título desde `repertorio.php` o `favoritos.php`.
  2. Se carga `reproductor.php` con el contenido correspondiente obtenido mediante `ContenidoDAO.php`.
  3. `ProgresoDAO.php` consulta si existe un avance previo y registra o actualiza el porcentaje/tiempo de visualización del usuario en dicho título.

* **Flujos alternos:**
  * **A1 (Contenido no encontrado):** Si el identificador del título no existe o no está disponible, el sistema muestra un mensaje de error y ofrece volver al repertorio.
  * **A2 (Reanudación desde último punto):** Si `ProgresoDAO.php` encuentra un registro previo, el reproductor sugiere o inicia la reproducción desde el último minuto guardado.

### Módulo de Listas Personales

#### **CU-08: Gestión de Favoritos**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `favoritos.php`, `FavoritoDAO.php`.

* **Descripción:** Permite agregar, consultar o eliminar títulos de la lista personal de favoritos del usuario.

* **Flujo básico:**
  1. El usuario marca un título como favorito desde el catálogo o accede directamente a `favoritos.php`.
  2. `FavoritoDAO.php` guarda la relación entre el usuario y el contenido, o recupera la lista completa de favoritos.
  3. El sistema actualiza la vista mostrando la lista personal de favoritos del usuario.

* **Flujos alternos:**
  * **A1 (Eliminar de favoritos):** Si el usuario selecciona quitar un título que ya estaba en favoritos, `FavoritoDAO.php` elimina el registro y actualiza la lista.
  * **A2 (Lista vacía):** Si el usuario aún no tiene títulos guardados, `favoritos.php` muestra un mensaje invitándolo a explorar `repertorio.php`.

#### **CU-09: Gestión de Lista "Ver Después"**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `VerDespuesDAO.php`, `repertorio.php`.

* **Descripción:** Permite marcar contenidos para ser visualizados en otro momento y consultar dicha lista pendiente.

* **Flujo básico:**
  1. El usuario selecciona la opción "Ver después" en un título desde `repertorio.php`.
  2. `VerDespuesDAO.php` registra el título en la lista pendiente del usuario en la base de datos.
  3. El usuario puede consultar su lista pendiente y acceder directamente a reproducir el contenido cuando lo desee.

* **Flujos alternos:**
  * **A1 (Título ya en lista o eliminación):** Si el título ya se encuentra en la lista, el sistema permite removerlo mediante `VerDespuesDAO.php` sin duplicar registros.

### Módulo de Reportes y Soporte

#### **CU-10: Consulta de Reporte de Avance**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `reporte_avance.php`, `ProgresoDAO.php`, `ReporteDAO.php`.

* **Descripción:** Muestra un resumen detallado del progreso de visualización del usuario en las distintas películas o series que ha comenzado a ver.

* **Flujo básico:**
  1. El usuario accede a `reporte_avance.php`.
  2. `ReporteDAO.php` y `ProgresoDAO.php` consultan el historial de reproducción del usuario.
  3. El sistema genera y muestra una tabla o resumen con los títulos vistos, porcentajes de avance y estado de finalización.

* **Flujos alternos:**
  * **A1 (Sin historial de reproducción):** Si el usuario no ha reproducido ningún contenido aún, el sistema muestra el reporte vacío con un mensaje informativo.

#### **CU-11: Consulta de Reporte de Cuenta**

* **Actor Principal:** Usuario Registrado.

* **Archivos relacionados:** `reporte_cuenta.php`, `ReporteDAO.php`, `MembresiaDAO.php`.

* **Descripción:** Presenta el estado actual de la cuenta del usuario, incluyendo información de su membresía activa, historial o detalles administrativos de su perfil.

* **Flujo básico:**
  1. El usuario accede a `reporte_cuenta.php`.
  2. `ReporteDAO.php` y `MembresiaDAO.php` recopilan los datos de la cuenta, plan contratado y vigencia.
  3. El sistema despliega el reporte detallado del estado de la cuenta del usuario.

* **Flujos alternos:**
  * **A1 (Sin membresía activa):** Si el usuario no posee una suscripción vigente, el reporte refleja el estado "Inactivo" o "Sin plan" y muestra un enlace hacia `membresia.php`.

#### **CU-12: Contacto y Soporte**

* **Actor Principal:** Visitante / Usuario Registrado.

* **Archivos relacionados:** `contactanos.php`, `img/equipo/`.

* **Descripción:** Permite conocer al equipo desarrollador detrás del proyecto y acceder a los canales o formulario de contacto de la plataforma.

* **Flujo básico:**
  1. El usuario o visitante accede a `contactanos.php`.
  2. El sistema muestra la información del equipo de desarrollo (con sus respectivas fotografías en `img/equipo/`) y los medios de contacto disponibles.
  3. Si utiliza el formulario de contacto, ingresa su mensaje y lo envía al sistema.

* **Flujos alternos:**
  * **A1 (Campos incompletos en formulario):** Si el usuario intenta enviar una consulta sin completar los campos requeridos, el sistema solicita llenar la información faltante antes de enviar.

## 3. Matriz Resumen de Actores vs. Casos de Uso

| Caso de Uso | Visitante | Usuario Registrado | Pasarela de Pago (Simulada) | 
| ----- | ----- | ----- | ----- | 
| **CU-01:** Registro de Usuario | ✅ | ❌ | ❌ | 
| **CU-02:** Inicio / Cierre de Sesión | ✅ | ✅ | ❌ | 
| **CU-03:** Gestión de Perfil y Avatar | ❌ | ✅ | ❌ | 
| **CU-04:** Consulta de Membresías | ✅ | ✅ | ❌ | 
| **CU-05:** Procesamiento de Pago | ❌ | ✅ | ✅ | 
| **CU-06:** Exploración del Repertorio | ❌ | ✅ | ❌ | 
| **CU-07:** Reproducción y Progreso | ❌ | ✅ | ❌ | 
| **CU-08:** Gestión de Favoritos | ❌ | ✅ | ❌ | 
| **CU-09:** Lista "Ver Después" | ❌ | ✅ | ❌ | 
| **CU-10:** Reporte de Avance | ❌ | ✅ | ❌ | 
| **CU-11:** Reporte de Cuenta | ❌ | ✅ | ❌ | 
| **CU-12:** Contacto y Soporte | ✅ | ✅ | ❌ | 
