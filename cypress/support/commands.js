// Comando reutilizable para autenticar al usuario antes de las pruebas
Cypress.Commands.add("login", (email, password) => {
  // cy.session guarda las cookies de PHP (PHPSESSID) para reutilizarlas entre tests
  cy.session([email, password], () => {
    cy.visit("/login.php");

    // Llenar credenciales y enviar el formulario
    cy.get('input[name="email"]').type(email);
    cy.get('input[name="password"]').type(password);
    cy.get('form').submit();

    // Verificar que salió del login (redirige a usuarios.php o membresia.php)
    cy.url().should("not.include", "login.php");
  });
});
