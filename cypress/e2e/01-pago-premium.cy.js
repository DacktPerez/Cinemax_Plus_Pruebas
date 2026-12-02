describe("CU-01: Pago de Membresía Premium", () => {
  let datos;

  before(() => {
    // Cargar datos desde el fixture
    cy.fixture("datos_prueba").then((d) => {
      datos = d;
    });
  });

  beforeEach(() => {
    // Precondición: iniciar sesión y seleccionar el plan Premium
    cy.login(datos.usuario.email, datos.usuario.pass);
    cy.visit("/membresia.php");
    cy.get('input[name="tipoMembresia"][value="premium"]').check({ force: true });
    cy.get('form').submit();
    cy.url().should("include", "pago.php");
  });

  it("Éxito: Procesa el pago con tarjeta válida (Luhn) y fecha futura", () => {
    cy.get('input[name="numeroTarjeta"]').type(datos.tarjetaValida.numero);
    cy.get('input[name="nombreTitular"]').type(datos.tarjetaValida.titular);
    cy.get('input[name="fechaExpiracion"]').type(datos.tarjetaValida.expiracion);
    cy.get('input[name="cvv"]').type(datos.tarjetaValida.cvv);
    cy.get('form').submit();

    // Debe mostrar mensaje de éxito
    cy.contains(/pago exitoso/i).should("be.visible");
  });

  it("Fallo 1: Rechaza tarjeta que no cumple el algoritmo de Luhn", () => {
    cy.get('input[name="numeroTarjeta"]').type(datos.tarjetaInvalidaLuhn.numero);
    cy.get('input[name="nombreTitular"]').type(datos.tarjetaInvalidaLuhn.titular);
    cy.get('input[name="fechaExpiracion"]').type(datos.tarjetaInvalidaLuhn.expiracion);
    cy.get('input[name="cvv"]').type(datos.tarjetaInvalidaLuhn.cvv);
    cy.get('form').submit();

    // Permanece en pago.php y muestra error de validación
    cy.url().should("include", "pago.php");
    cy.contains(/inválid|rechazad|error/i).should("be.visible");
  });

  it("Fallo 2: Rechaza tarjeta con fecha de expiración vencida", () => {
    cy.get('input[name="numeroTarjeta"]').type(datos.tarjetaVencida.numero);
    cy.get('input[name="nombreTitular"]').type(datos.tarjetaVencida.titular);
    cy.get('input[name="fechaExpiracion"]').type(datos.tarjetaVencida.expiracion);
    cy.get('input[name="cvv"]').type(datos.tarjetaVencida.cvv);
    cy.get('form').submit();

    // Verifica el mensaje específico de tarjeta vencida
    cy.contains("La tarjeta está vencida.").should("be.visible");
  });
});
