describe("CU-02: Gestión de Perfiles", () => {
  let datos;

  before(() => {
    cy.fixture("datos_prueba").then((d) => {
      datos = d;
    });
  });

  it("Éxito: Crea un nuevo perfil con nombre válido y aparece en la lista", () => {
    cy.login(datos.usuario.email, datos.usuario.pass);
    cy.visit("/usuarios.php");

    // Nombre único usando timestamp para evitar colisiones
    const nombrePerfil = `Perfil_${Date.now()}`;
    cy.get('input[name="nombre"]').type(nombrePerfil);
    cy.get('select[name="generoFavorito"]').select("Acción");
    cy.get('form').submit();

    // Verifica que el perfil recién creado se renderice en la página
    cy.contains(nombrePerfil).should("be.visible");
  });

  it("Fallo 1: No permite crear un perfil si el campo nombre está vacío", () => {
    cy.login(datos.usuario.email, datos.usuario.pass);
    cy.visit("/usuarios.php");

    // Enviar el formulario sin escribir nombre
    cy.get('input[name="nombre"]').clear();
    cy.get('form').submit();

    // Permanece en usuarios.php sin crear un perfil vacío
    cy.url().should("include", "usuarios.php");
  });

  it("Fallo 2: Redirige a login.php si se intenta acceder sin sesión activa", () => {
    // Limpiar cookies para simular usuario no autenticado
    cy.clearCookies();
    cy.visit("/usuarios.php");

    // El guardia de autenticación debe redirigir al login
    cy.url().should("include", "login.php");
  });
});
