const { defineConfig } = require('cypress');

module.exports = defineConfig({
  e2e: {
    baseUrl: process.env.CYPRESS_BASE_URL || 'https://lh-reg-kaluga-26.golosoff.su',
    supportFile: 'cypress/support/e2e.js',
    specPattern: 'cypress/e2e/**/*.cy.{js,jsx,ts,tsx}',
    viewportWidth: 1280,
    viewportHeight: 900,
    defaultCommandTimeout: 15000,
    requestTimeout: 20000,
    chromeWebSecurity: false,
    video: false,
    retries: {
      runMode: 1,
      openMode: 0,
    },
  },
});
