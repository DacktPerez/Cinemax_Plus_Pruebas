# CinemaxPlus

Plataforma de streaming (estilo Netflix) hecha con **PHP 8 + Apache (XAMPP) + MySQL/MariaDB** (PDO).

## Funcionalidades
- Registro directo e inicio de sesión con hash SHA-256 + salt (compatible con cuentas legacy en texto plano).
- Membresías (Regular gratis / Premium con pago simulado y validación de tarjetas mediante **algoritmo de Luhn**).
- Perfiles por cuenta (estilo Netflix); favoritos, "Ver más tarde" y progreso son **por perfil**.
- Catálogo de 35 películas (5 por género) con filtro por género.
- Reproductor de video HTML5 que guarda el avance y retoma donde quedaste.
- Filas "Continuar viendo" (con barra de %) y "Ver más tarde" en el catálogo.
- Reportes: avance de reproducción y cuenta (membresía + perfiles).

## Requisitos
- PHP 8.1+ con extensión `pdo_mysql` (XAMPP)
- MySQL 8 o MariaDB 10.4+ (XAMPP)

## Puesta en marcha rápida (XAMPP)
1. Importar `database_mariadb.sql` en phpMyAdmin o MariaDB (crea la BD `cinemax_plus` completa con datos de prueba).
2. Iniciar **Apache** y **MySQL** en el Panel de Control de XAMPP.
3. Entrar a `http://localhost/cinemax_plus_pruebas/` — usuario de prueba: `carlos@gmail.com` / `123456`.

La conexión a BD se puede configurar con variables de entorno
(`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`); por defecto usa `localhost:3306`, `cinemax_plus`, `root` sin contraseña.

## Estructura
```
config/              Bootstrap de sesión, helpers y guardia de autenticación
modelo/              Clases DAO y utilidades (PDO, PasswordUtil, TarjetaUtil)
css/                 Estilos globales
img/                 Avatares y fotos del equipo
*.php                Páginas de la aplicación
database_mariadb.sql Dump completo de la BD (esquema + datos de prueba)
```
