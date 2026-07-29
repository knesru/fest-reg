const PLATE_LETTERS = 'ABCEHKMOPTXY';

const FIRST_NAMES = [
  'Александр', 'Борис', 'Вадим', 'Григорий', 'Денис',
  'Егор', 'Женя', 'Захар', 'Иван',
];

const LAST_NAMES = [
  'Иванов', 'Петров', 'Сидоров', 'Тестов', 'Щекочихин-Крестовоздвиженский',
];

const PATRONYMICS = [
  'Александрович', 'Борисович', 'Вадимович', 'Григорьевич', 'Денисович',
  'Егорович', 'Евгеньевич', 'Захарович', 'Иванович',
];

const TOWNS = [
  'Тестусинск', 'Москва', 'Калуга', 'Тольятти', 'Бронницы', 'Покров', 'Питер', 'Таллин',
];

const MARKS = ['Ваз', 'Газ', 'Урал', 'Мерседес', 'Шкода'];

const MODELS = [
  '2101', '2102', '2103', 'Надежда', '600', 'Октавия', 'Паджеро', '3520', '255', 'А Б В',
];

const CLUBS = ['Lada History Test', 'Ретро Тест Клуб', 'Спутник Club'];

const CYR_TO_LAT = {
  а: 'a', б: 'b', в: 'v', г: 'g', д: 'd', е: 'e', ё: 'e', ж: 'zh', з: 'z',
  и: 'i', й: 'y', к: 'k', л: 'l', м: 'm', н: 'n', о: 'o', п: 'p', р: 'r',
  с: 's', т: 't', у: 'u', ф: 'f', х: 'h', ц: 'c', ч: 'ch', ш: 'sh', щ: 'sch',
  ъ: '', ы: 'y', ь: '', э: 'e', ю: 'yu', я: 'ya',
  '-': '', ' ': '',
};

const CAPTCHA_NUMBERS = {
  один: 1, два: 2, три: 3, четыре: 4, пять: 5,
  шесть: 6, семь: 7, восемь: 8, девять: 9,
};

function pick(list) {
  return list[Math.floor(Math.random() * list.length)];
}

function randomInt(min, max) {
  return Math.floor(Math.random() * (max - min + 1)) + min;
}

function randomFromCharset(charset, length) {
  let out = '';
  for (let i = 0; i < length; i += 1) {
    out += charset[Math.floor(Math.random() * charset.length)];
  }
  return out;
}

export function buildMatrix() {
  const plateTypes = ['normal', 'foreign', 'legacy'];
  const rallyValues = ['YES', 'NO'];
  const withClubValues = [true, false];
  const withBlValues = [true, false];
  const cases = [];

  plateTypes.forEach((plateType) => {
    rallyValues.forEach((rallye) => {
      withClubValues.forEach((withClub) => {
        withBlValues.forEach((withBl) => {
          cases.push({
            plateType,
            rallye,
            withClub,
            withBl,
            title: [
              plateType,
              `rally=${rallye}`,
              withClub ? 'club' : 'no-club',
              withBl ? 'bl=svoi' : 'no-bl',
            ].join(' | '),
          });
        });
      });
    });
  });

  return cases;
}

export function generateNormalPlate() {
  const regionLen = Math.random() < 0.5 ? 2 : 3;
  return (
    randomFromCharset(PLATE_LETTERS, 1)
    + randomFromCharset('0123456789', 3)
    + randomFromCharset(PLATE_LETTERS, 2)
    + randomFromCharset('0123456789', regionLen)
  );
}

export function generateForeignPlate() {
  const charset = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ';
  const length = randomInt(3, 7);
  let plate = randomFromCharset(charset, length).trim();
  if (plate.length < 3) {
    plate = `X${randomInt(10, 99)} Y`;
  }
  return plate.slice(0, 7);
}

export function buildPerson() {
  let first = pick(FIRST_NAMES);
  let last = pick(LAST_NAMES);
  let middle = pick(PATRONYMICS);
  let full = `${last} ${first} ${middle}`;

  // name_owner max:50
  while (full.length > 50) {
    last = pick(LAST_NAMES.filter((item) => item !== 'Щекочихин-Крестовоздвиженский'));
    first = pick(FIRST_NAMES);
    middle = pick(PATRONYMICS);
    full = `${last} ${first} ${middle}`;
  }

  return { first, last, middle, full };
}

export function buildEmail(first, last) {
  const source = `${first}${last}`.toLowerCase();
  let local = '';
  for (let i = 0; i < source.length; i += 1) {
    const ch = source[i];
    local += Object.prototype.hasOwnProperty.call(CYR_TO_LAT, ch) ? CYR_TO_LAT[ch] : ch;
  }
  local = local.replace(/[^a-z0-9]/g, '');
  if (local.length < 3) {
    local = `user${randomInt(100, 999)}`;
  }
  const cutTo = randomInt(3, local.length);
  return `${local.slice(0, cutTo)}@test.test`;
}

export function buildPhone() {
  return `+7900${randomFromCharset('0123456789', 7)}`;
}

export function pickTown() {
  return pick(TOWNS);
}

export function pickMark() {
  return pick(MARKS);
}

export function pickModel() {
  return pick(MODELS);
}

export function pickClub() {
  return pick(CLUBS);
}

export function pickYear() {
  return randomInt(1960, 1995);
}

export function pickCondition() {
  return Math.random() < 0.5 ? 'PRESERVED' : 'RESTORED';
}

/**
 * Решает капчу вида "пять плюс три = ?" из label[for=captcha].
 */
export function solveCaptchaFromLabel(labelText) {
  const cleaned = String(labelText)
    .replace(/\s*=\s*\??\s*$/u, '')
    .trim()
    .toLowerCase();
  const parts = cleaned.split(/\s+/);
  if (parts.length < 3) {
    throw new Error(`Не удалось разобрать капчу: ${labelText}`);
  }
  const a = CAPTCHA_NUMBERS[parts[0]];
  const op = parts[1];
  const b = CAPTCHA_NUMBERS[parts[2]];
  if (!a || !b || (op !== 'плюс' && op !== 'минус')) {
    throw new Error(`Не удалось разобрать капчу: ${labelText}`);
  }
  return op === 'плюс' ? a + b : a - b;
}

Cypress.Commands.add('fillFestStep1', ({ plate, foreign = false, town, withBl = false }) => {
  const url = withBl ? '/?bl=svoi' : '/';
  cy.visit(url);
  cy.get('#znak_auto').clear().type(plate);
  if (foreign) {
    cy.get('#znak_check').check({ force: true });
  }
  cy.get('#town_auto').clear().type(town);
  cy.contains('button.btn-primary', 'Продолжить').click();
});

Cypress.Commands.add('uploadFestPhotos', (files = ['photos/1.jpg', 'photos/2.jpg']) => {
  cy.intercept('POST', '**/photos/upload').as('photoUpload');
  cy.get('#photos').should('exist');

  // Не путь к файлу, а Buffer + mimeType: иначе PHP/Laravel часто видит octet-stream → 422
  cy.fixture(files[0], 'base64').then((img1) => {
    cy.fixture(files[1], 'base64').then((img2) => {
      cy.get('#photos').selectFile(
        [
          {
            contents: Cypress.Buffer.from(img1, 'base64'),
            fileName: 'fest-1.jpg',
            mimeType: 'image/jpeg',
            lastModified: Date.now(),
          },
          {
            contents: Cypress.Buffer.from(img2, 'base64'),
            fileName: 'fest-2.jpg',
            mimeType: 'image/jpeg',
            lastModified: Date.now(),
          },
        ],
        { force: true }
      );
    });
  });

  cy.wait('@photoUpload').its('response.statusCode').should('eq', 200);
  cy.get('@photoUpload').its('response.body.error').should('satisfy', (e) => !e);
  cy.get('#file-names', { timeout: 20000 }).should('contain', 'Фото 1');
  cy.get('#file-names').should('contain', 'Фото 2');
});

Cypress.Commands.add('solveFestCaptcha', () => {
  cy.get('label[for="captcha"]').invoke('text').then((text) => {
    const answer = solveCaptchaFromLabel(text);
    cy.get('#captcha').clear().type(String(answer));
  });
});
