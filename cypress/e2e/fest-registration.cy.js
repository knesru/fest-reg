import {
  buildEmail,
  buildMatrix,
  buildPerson,
  buildPhone,
  generateForeignPlate,
  generateNormalPlate,
  pickClub,
  pickCondition,
  pickMark,
  pickModel,
  pickTown,
  pickYear,
} from '../support/fest-helpers';

describe('Фестиваль: полная регистрация (24 позитивных + 2 legacy REG22)', () => {
  const cases = buildMatrix();
  let legacyPlates = [];
  let legacyCursor = 0;

  before(() => {
    cy.fixture('auto_2022').then((data) => {
      legacyPlates = data.plates || [];
      expect(
        legacyPlates.length,
        'нужны номера в fixtures/auto_2022.json (минимум 10: 8 matrix + 2 REG22)'
      ).to.be.at.least(10);
    });
  });

  function nextLegacyPlate() {
    expect(legacyCursor, 'закончились legacy-номера').to.be.lessThan(legacyPlates.length);
    const plate = legacyPlates[legacyCursor];
    legacyCursor += 1;
    return plate;
  }

  cases.forEach((testCase) => {
    it(testCase.title, () => {
      const town = pickTown();
      const person = buildPerson();
      const email = buildEmail(person.first, person.last);
      const phone = buildPhone();
      let plate;
      let foreign = false;
      let isLegacy = false;

      if (testCase.plateType === 'normal') {
        plate = generateNormalPlate();
      } else if (testCase.plateType === 'foreign') {
        plate = generateForeignPlate();
        foreign = true;
      } else {
        isLegacy = true;
        plate = nextLegacyPlate();
      }

      cy.fillFestStep1({
        plate,
        foreign,
        town,
        withBl: testCase.withBl,
      });

      // Шаг 2
      cy.url().should('include', '/step2');
      cy.get('#znak_auto').should('be.visible');

      if (isLegacy) {
        cy.contains('регистрировались на наши мероприятия раньше', { matchCase: false })
          .should('be.visible');
        cy.get('#name_mark_auto').invoke('val').should('not.be.empty');
        cy.get('#name_model_auto').invoke('val').should('not.be.empty');
        cy.get('#year_auto').invoke('val').should('not.be.empty');
        cy.get('#name_owner').invoke('val').should('not.be.empty');
      } else {
        cy.get('#name_mark_auto').clear().type(pickMark());
        cy.get('#name_model_auto').clear().type(pickModel());
        cy.get('#year_auto').clear().type(String(pickYear()));
        cy.get('#name_owner').clear().type(person.full);
        cy.uploadFestPhotos(['photos/1.jpg', 'photos/2.jpg']);
      }

      cy.get('#condition_auto').select(pickCondition());

      if (testCase.withClub) {
        cy.get('#name_club').clear().type(pickClub());
      } else {
        cy.get('#name_club').clear();
      }

      // Для legacy оставляем предзаполненное ФИО, контакты всё равно задаём тестовые
      if (!isLegacy) {
        cy.get('#name_owner').should('have.value', person.full);
      }

      cy.get('#phone_owner').clear().type(phone);
      cy.get('#email_owner').clear().type(email);
      cy.get('#rallye').select(testCase.rallye);

      cy.get('#agreement').check({ force: true });
      cy.solveFestCaptcha();

      cy.contains('button.btn-primary', 'Отправить').click();

      cy.url({ timeout: 30000 }).should('include', '/congratulations');
      cy.contains('.card-header', 'Регистрация завершена').should('be.visible');
    });
  });

  // +2: legacy, на шаге 2 не трогаем предзаполненные поля (город с шага 1 уже отличается → REG22)
  [
    { withBl: true, title: 'legacy | untouched step2 | REG22 | bl=svoi' },
    { withBl: false, title: 'legacy | untouched step2 | REG22 | no-bl' },
  ].forEach((testCase) => {
    it(testCase.title, () => {
      const plate = nextLegacyPlate();

      cy.fillFestStep1({
        plate,
        town: pickTown(),
        withBl: testCase.withBl,
      });

      cy.url().should('include', '/step2');
      cy.contains('регистрировались на наши мероприятия раньше', { matchCase: false })
        .should('be.visible');
      cy.get('#name_mark_auto').invoke('val').should('not.be.empty');
      cy.get('#name_model_auto').invoke('val').should('not.be.empty');
      cy.get('#year_auto').invoke('val').should('not.be.empty');
      cy.get('#name_owner').invoke('val').should('not.be.empty');
      cy.get('#phone_owner').invoke('val').should('not.be.empty');
      cy.get('#email_owner').invoke('val').should('not.be.empty');

      // Обязательные формальности; condition_auto в сравнение legacy не входит
      cy.get('#condition_auto').select(pickCondition());
      cy.get('#agreement').check({ force: true });
      cy.solveFestCaptcha();
      cy.contains('button.btn-primary', 'Отправить').click();

      cy.url({ timeout: 30000 }).should('include', '/congratulations');
      cy.url().should('include', 'status=REG22');
      cy.contains('Поздравляем!').should('be.visible');
      cy.contains('принята и одобрена').should('not.exist');
    });
  });
});
