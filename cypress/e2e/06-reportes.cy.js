describe("CU-06: Consulta de Reporte de Avance", () => {
  let datos;

  before(() => {
    // Cargar credenciales desde el fixture
    cy.fixture("datos_prueba").then((d) => {
      datos = d;
    });
  });

  it("Éxito: Muestra el reporte de avance cuando hay sesión y perfil activo", () => {
    // Precondición: iniciar sesión y seleccionar un perfil en usuarios.php
    cy.login(datos.usuario.email, datos.usuario.pass);
    cy.visit("/usuarios.php");
    cy.get("a[href*='repertorio.php']").first().click();

    // Navegar al reporte de avance
    cy.visit("/reporte_avance.php");

    // Verificar que carga la página y muestra el encabezado del reporte
    cy.url().should("include", "reporte_avance.php");
    cy.contains("Mi avance de reproducción").should("be.visible");
  });

  it("Fallo 1: Redirige a usuarios.php si el usuario está logueado pero sin perfil seleccionado", () => {
    // Iniciar sesión limpiando cualquier perfil previo en sesión
    cy.clearCookies();
    cy.login(datos.usuario.email, datos.usuario.pass);

    // Intentar entrar directo al reporte sin haber elegido perfil
    cy.visit("/reporte_avance.php");

    // El guardia de perfil debe redirigir a la selección de perfiles
    cy.url().should("include", "usuarios.php");
  });

  it("Fallo 2: Redirige a login.php si se intenta acceder sin sesión activa", () => {
    // Limpiar cookies para simular usuario no autenticado
    cy.clearCookies();
    cy.visit("/reporte_avance.php");

    // El guardia de autenticación debe redirigir al login
    cy.url().should("include", "login.php");
  });
});
