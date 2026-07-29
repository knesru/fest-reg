// ***********************************************************
// Support file loaded before every e2e test.
// ***********************************************************

import './fest-helpers';

// Старый photos.js на страницах без #znak_auto кидал TypeError (уже починен в public/js).
Cypress.on('uncaught:exception', (err) => {
  if (/getElementById/.test(err.message) && /null/.test(err.message)) {
    return false;
  }
  return true;
});
