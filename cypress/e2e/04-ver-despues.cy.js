describe('CU-04: Lista "Ver más tarde" (AJAX)', () => {
  let datos;

  before(() => {
    cy.fixture("datos_prueba").then((d) => {
      datos = d;
    });
  });

  beforeEach(() => {
    cy.login(datos.usuario.email, datos.usuario.pass);
  });

  it('Éxito: Agrega una película a "Ver más tarde" desde el catálogo', () => {
    cy.intercept("POST", "**/repertorio.php").as("verDespues");

    cy.visit("/usuarios.php");
    cy.get("a[href*='repertorio.php']").first().click();

    // Clic en el botón de reloj ("Ver más tarde")
    cy.get('[data-action="verdespues"], .btn-verdespues').first().click();
    cy.wait("@verDespues").its("response.statusCode").should("eq", 200);
  });

  it('Fallo 1: Devuelve error JSON si el perfil está vacío en "verdespues"', () => {
    cy.request({
      method: "POST",
      url: "/repertorio.php",
      form: true,
      body: {
        action: "verdespues",
        perfil: "",
        id: datos.peliculaIdValido,
      },
    }).then((resp) => {
      expect(resp.body).to.have.property("error");
    });
  });

  it('Fallo 2: Devuelve error JSON si falta el ID de la película', () => {
    cy.request({
      method: "POST",
      url: "/repertorio.php",
      form: true,
      body: {
        action: "verdespues",
        perfil: "perfil_test",
        id: "",
      },
    }).then((resp) => {
      expect(resp.body).to.have.property("error");
    });
  });
});
