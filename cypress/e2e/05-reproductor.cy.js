describe("CU-05: Reproducción y Guardado de Avance", () => {
  let datos;

  before(() => {
    cy.fixture("datos_prueba").then((d) => {
      datos = d;
    });
  });

  beforeEach(() => {
    cy.login(datos.usuario.email, datos.usuario.pass);
    // Seleccionar un perfil para que $_SESSION['perfilKey'] exista
    cy.visit("/usuarios.php");
    cy.get("a[href*='repertorio.php']").first().click();
  });

  it("Éxito: Abre el reproductor y guarda el avance de reproducción", () => {
    cy.visit(`/reproductor.php?id=${datos.peliculaIdValido}`);
    cy.get("video").should("exist");

    // Simular petición AJAX de guardado de progreso
    cy.request({
      method: "POST",
      url: "/reproductor.php",
      form: true,
      body: {
        action: "guardar",
        id: datos.peliculaIdValido,
        segundosVideo: 120,
        duracionVideo: 600,
        duracionTotal: 120,
      },
    }).then((resp) => {
      expect(resp.body).to.deep.equal({ ok: true });
    });
  });

  it("Fallo 1: Redirige a repertorio.php si se accede sin parámetro id", () => {
    cy.visit("/reproductor.php");
    cy.url().should("include", "repertorio.php");
  });

  it("Fallo 2: Devuelve ok: false si se intenta guardar avance con id <= 0", () => {
    cy.request({
      method: "POST",
      url: "/reproductor.php",
      form: true,
      body: {
        action: "guardar",
        id: 0,
        segundosVideo: 50,
        duracionVideo: 600,
        duracionTotal: 120,
      },
    }).then((resp) => {
      expect(resp.body).to.deep.equal({ ok: false });
    });
  });
});
