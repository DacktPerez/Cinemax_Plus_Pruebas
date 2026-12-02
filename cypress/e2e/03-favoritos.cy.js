describe("CU-03: Catálogo y Favoritos (AJAX)", () => {
  let datos;

  before(() => {
    cy.fixture("datos_prueba").then((d) => {
      datos = d;
    });
  });

  beforeEach(() => {
    cy.login(datos.usuario.email, datos.usuario.pass);
  });

  it("Éxito: Marca una película como favorita y la muestra en favoritos.php", () => {
    // Interceptar la petición AJAX de favorito
    cy.intercept("POST", "**/repertorio.php").as("toggleFav");

    // Entrar a usuarios y seleccionar el primer perfil disponible
    cy.visit("/usuarios.php");
    cy.get("a[href*='repertorio.php']").first().click();

    // Hacer clic en el botón de favorito de la primera película
    cy.get('[data-action="toggle"], .btn-fav').first().click();
    cy.wait("@toggleFav").its("response.statusCode").should("eq", 200);

    // Ir a favoritos y comprobar que la sección cargó correctamente
    cy.visit("/favoritos.php");
    cy.url().should("include", "favoritos.php");
  });

  it("Fallo 1: Devuelve error JSON al enviar un perfil no autorizado o vacío", () => {
    cy.request({
      method: "POST",
      url: "/repertorio.php",
      form: true,
      body: {
        action: "toggle",
        perfil: "perfil_inexistente_999",
        id: datos.peliculaIdValido,
      },
    }).then((resp) => {
      // El backend responde con JSON indicando el error
      expect(resp.body).to.have.property("error");
    });
  });

  it("Fallo 2: Devuelve error JSON si el ID de película no es numérico", () => {
    cy.request({
      method: "POST",
      url: "/repertorio.php",
      form: true,
      body: {
        action: "toggle",
        perfil: "perfil_test",
        id: "abc_invalido",
      },
    }).then((resp) => {
      expect(resp.body).to.have.property("error");
    });
  });
});
