const { defineConfig } = require("cypress");

module.exports = defineConfig({
  projectId: 'y6yvmm',
  e2e: {
    // URL base del proyecto en XAMPP (ajusta el puerto o carpeta si es necesario)
    baseUrl: "http://localhost/Cinemax_Plus_Pruebas",
    // Desactiva la grabación de video para acelerar la ejecución local
    video: false,
    // Tiempo máximo de espera por defecto para comandos (en milisegundos)
    defaultCommandTimeout: 8000,
    setupNodeEvents(on, config) {
      // Aquí se pueden registrar plugins o eventos de Node si se requieren
    },
  },
});
