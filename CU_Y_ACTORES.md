# Documentación de Actores y Casos de Uso — Cinemax Plus

Este documento complementa el `README.md` principal, detallando los actores del sistema, los tipos de usuarios y los casos de uso funcionales identificados a partir de la arquitectura del proyecto (`Cinemax_Plus_Pruebas`).

---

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

---

## 2. Casos de Uso Principales

### Módulo de Acceso y Gestión de Cuenta

#### **CU-01: Registro de Usuario**
* **Actor Principal:** Visitante.
* **Archivos relacionados:** `registro.php`, `PasswordUtil.php`, `ConexionDB.php`.
* **Descripción:** Permite a un visitante crear una nueva cuenta en Cinemax Plus ingresando sus datos personales y contraseña (la cual es procesada de forma segura mediante `PasswordUtil.php`).
* **Flujo básico:**
  1. El visitante accede a `registro.php`.
  2. Completa el formulario de registro.
  3. El sistema valida los datos, encripta la contraseña y almacena el nuevo usuario en MariaDB.

#### **CU-02: Inicio y Cierre de Sesión**
* **Actor Principal:** Visitante / Usuario Registrado.
* **Archivos relacionados:** `login.php`, `logout.php`, `bootstrap.php`.
* **Descripción:** Permite autenticar al usuario para acceder a las funciones privadas o cerrar su sesión activa de forma segura.

#### **CU-03: Gestión de Perfil y Selección de Avatar**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `usuarios.php`, `img/avatars/`.
* **Descripción:** Permite al usuario visualizar y actualizar su información de perfil, incluyendo la selección o cambio de su imagen de avatar (ej. Gumball, Shrek, Spiderman, SpongeBob, KanyeBear).

---

### Módulo de Membresías y Pagos

#### **CU-04: Consulta de Planes de Membresía**
* **Actor Principal:** Visitante / Usuario Registrado.
* **Archivos relacionados:** `membresia.php`, `MembresiaDAO.php`.
* **Descripción:** Muestra los diferentes niveles o planes de suscripción disponibles, sus beneficios y costos.

#### **CU-05: Procesamiento de Pago de Suscripción**
* **Actor Principal:** Usuario Registrado.
* **Actor Secundario:** Pasarela de Pago (`TarjetaUtil.php`).
* **Archivos relacionados:** `pago.php`, `MembresiaDAO.php`, `TarjetaUtil.php`.
* **Descripción:** Permite al usuario ingresar los datos de su tarjeta para adquirir o renovar una membresía.
* **Flujo básico:**
  1. El usuario selecciona un plan y accede a `pago.php`.
  2. Ingresa los datos de su método de pago.
  3. `TarjetaUtil.php` valida la información de la tarjeta.
  4. `MembresiaDAO.php` registra el pago y actualiza el estado de la suscripción del usuario.

---

### Módulo de Catálogo y Reproducción

#### **CU-06: Exploración del Repertorio**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `repertorio.php`, `ContenidoDAO.php`.
* **Descripción:** Permite navegar, buscar y filtrar las películas o series disponibles en el catálogo de la plataforma.

#### **CU-07: Reproducción de Contenido y Registro de Progreso**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `reproductor.php`, `ProgresoDAO.php`, `ContenidoDAO.php`.
* **Descripción:** Permite visualizar el contenido multimedia seleccionado y guarda automáticamente el avance de visualización.
* **Flujo básico:**
  1. El usuario selecciona un título desde `repertorio.php` o `favoritos.php`.
  2. Se carga `reproductor.php` con el contenido correspondiente.
  3. `ProgresoDAO.php` registra o actualiza el porcentaje/tiempo de avance del usuario en dicho título.

---

### Módulo de Listas Personales

#### **CU-08: Gestión de Favoritos**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `favoritos.php`, `FavoritoDAO.php`.
* **Descripción:** Permite agregar, consultar o eliminar títulos de la lista personal de favoritos del usuario.

#### **CU-09: Gestión de Lista "Ver Después"**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `VerDespuesDAO.php`, `repertorio.php`.
* **Descripción:** Permite marcar contenidos para ser visualizados en otro momento y consultar dicha lista pendiente.

---

### Módulo de Reportes y Soporte

#### **CU-10: Consulta de Reporte de Avance**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `reporte_avance.php`, `ProgresoDAO.php`, `ReporteDAO.php`.
* **Descripción:** Muestra un resumen detallado del progreso de visualización del usuario en las distintas películas o series que ha comenzado a ver.

#### **CU-11: Consulta de Reporte de Cuenta**
* **Actor Principal:** Usuario Registrado.
* **Archivos relacionados:** `reporte_cuenta.php`, `ReporteDAO.php`, `MembresiaDAO.php`.
* **Descripción:** Presenta el estado actual de la cuenta del usuario, incluyendo información de su membresía activa, historial o detalles administrativos de su perfil.

#### **CU-12: Contacto y Soporte**
* **Actor Principal:** Visitante / Usuario Registrado.
* **Archivos relacionados:** `contactanos.php`, `img/equipo/`.
* **Descripción:** Permite conocer al equipo desarrollador detrás del proyecto y acceder a los canales o formulario de contacto de la plataforma.

---

## 3. Matriz Resumen de Actores vs. Casos de Uso

| Caso de Uso | Visitante | Usuario Registrado | Pasarela de Pago (Simulada) |
| :--- | :---: | :---: | :---: |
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