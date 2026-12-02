-- Тестовые данные EventTix. Файл сгенерирован database/tools/generate_seed.py
-- Все даты событий заданы относительно CURRENT_DATE, поэтому данные не «протухают».
-- Для повторного обновления дат без потери заказов: php database/refresh_dates.php
SET client_encoding = 'UTF8';
SET TIME ZONE 'Asia/Almaty';

INSERT INTO roles (id, name) VALUES (1, 'user'), (2, 'admin');
INSERT INTO categories (id, slug, name, has_seating) VALUES
  (1, 'concert', 'Концерты', TRUE),
  (2, 'theatre', 'Театр', TRUE),
  (3, 'standup', 'StandUp', FALSE),
  (4, 'family', 'Семья', TRUE),
  (5, 'tours', 'Туры', FALSE),
  (6, 'sport', 'Спорт', TRUE),
  (7, 'art', 'Искусство', FALSE),
  (8, 'entertainment', 'Развлечения', FALSE);
INSERT INTO venues (id, name, city, address, capacity) VALUES
  (1, 'Almaty Arena', 'Алматы', 'г. Алматы, Almaty Arena', 400),
  (2, 'Джаз-клуб «Алатау»', 'Алматы', 'г. Алматы, Джаз-клуб «Алатау»', 80),
  (3, 'Казахская филармония', 'Алматы', 'г. Алматы, Казахская филармония', 300),
  (4, 'Halyk Arena', 'Алматы', 'г. Алматы, Halyk Arena', 500),
  (5, 'Palace of Sports', 'Алматы', 'г. Алматы, Palace of Sports', 400),
  (6, 'Art Shelter Bunker', 'Алматы', 'г. Алматы, Art Shelter Bunker', 60),
  (7, 'КазНТОБ имени Абая', 'Алматы', 'г. Алматы, КазНТОБ имени Абая', 250),
  (8, 'Театр им. Лермонтова', 'Алматы', 'г. Алматы, Театр им. Лермонтова', 160),
  (9, 'Театр им. Ауэзова', 'Алматы', 'г. Алматы, Театр им. Ауэзова', 180),
  (10, 'ТЮЗ им. Сац', 'Алматы', 'г. Алматы, ТЮЗ им. Сац', 140),
  (11, 'Дэ Кул', 'Алматы', 'г. Алматы, Дэ Кул', 200),
  (12, 'Stand Up Camp', 'Алматы', 'г. Алматы, Stand Up Camp', 120),
  (13, 'Comedy Club Almaty', 'Алматы', 'г. Алматы, Comedy Club Almaty', 90),
  (14, 'The Barley', 'Алматы', 'г. Алматы, The Barley', 70),
  (15, 'Stand Up Club', 'Алматы', 'г. Алматы, Stand Up Club', 80),
  (16, 'Театр «Жас Сахна»', 'Алматы', 'г. Алматы, Театр «Жас Сахна»', 100),
  (17, 'Парк Горького', 'Алматы', 'г. Алматы, Парк Горького', 350),
  (18, 'Дом Школьников', 'Алматы', 'г. Алматы, Дом Школьников', 150),
  (19, 'пл. Республики', 'Алматы', 'г. Алматы, пл. Республики', 40),
  (20, 'Цирк Алматы', 'Алматы', 'г. Алматы, Цирк Алматы', 45),
  (21, 'Парк Первого Президента', 'Алматы', 'г. Алматы, Парк Первого Президента', 30),
  (22, 'Центральный стадион', 'Алматы', 'г. Алматы, Центральный стадион', 600),
  (23, 'Almaty Museum of Arts', 'Алматы', 'г. Алматы, Almaty Museum of Arts', 200),
  (24, 'R-Quest', 'Алматы', 'г. Алматы, R-Quest', 30),
  (25, 'Mega Center', 'Алматы', 'г. Алматы, Mega Center', 150);
INSERT INTO users (id, role_id, full_name, email, password_hash, phone, created_at) VALUES
  (1, 2, 'Администратор Билетона', 'admin@example.kz', '$2y$10$39DFuEUYCT0REjHwZNqDtOhfOoNXn43x4Rtap8A4FDDnBu4OIUINO', '+77000000001', now() - interval '57 days'),
  (2, 1, 'Тестовый Пользователь', 'user@example.kz', '$2y$10$ZZYGPLesfz497uhCTQ9lJOBPQwHz7oP2NZ7NBIXNO8OpuT/Cb.2DC', '+77000000002', now() - interval '54 days'),
  (3, 1, 'Айгерим Сейтказиева', 'aigerim@example.kz', '$2y$10$gNr0OLWL8gMAKXocjy/uNul.s/oBzCCSecttG.tOqxfr55YkcwUWS', '+77011112233', now() - interval '51 days'),
  (4, 1, 'Данияр Ахметов', 'daniyar@example.kz', '$2y$10$LTqXU2gNio4PCqYR0FBQhOgCUw4vIKVGb38hc8d66rtzkT2QMsZyO', '+77022223344', now() - interval '48 days'),
  (5, 1, 'Мадина Нурланова', 'madina@example.kz', '$2y$10$95phI5RhN14FoZh0B1nMQudYwVOLfJd.iPrphq.n3frLZUeGVWjDO', '+77033334455', now() - interval '45 days'),
  (6, 1, 'Ерлан Жумабаев', 'yerlan@example.kz', '$2y$10$yfss0WfOhMWZmXtwtXwNa.d7iXvl62v6oXgZwM6mgOj0Cr2OooeH6', '+77044445566', now() - interval '42 days'),
  (7, 1, 'Алина Ким', 'alina@example.kz', '$2y$10$QchVcJy1v8Qya09ZtOR6fOtUXDK7YR/CipaKdn1QoA36vfJmBRyzO', '+77055556677', now() - interval '39 days'),
  (8, 1, 'Тимур Беков', 'timur@example.kz', '$2y$10$YHPKRx0HglOYRUEVWPa4VuSwODsbjUBiohNkkqVtqoga08/YtOnaS', '+77066667788', now() - interval '36 days'),
  (9, 1, 'Сания Оспанова', 'saniya@example.kz', '$2y$10$SQM8MuMDCupQkWxc098Yl.OwFAahkKciUfgjJqp/JfdENjnr./.we', '+77077778899', now() - interval '33 days'),
  (10, 1, 'Артём Иванов', 'artem@example.kz', '$2y$10$iFVgN4ABpW.id/MPHUH4uexCEWh9wxP2XIxdqpeP07lBqWbKGNq/q', '+77088889900', now() - interval '30 days');
INSERT INTO events (id, category_id, venue_id, title, description, features, starts_at, age_limit, image, status, seat_rows, seats_per_row, vip_rows) VALUES
  (1, 1, 1, 'Рок-фестиваль «Алатау Рок»', 'Главная рок-сцена осени: шесть групп, большой свет и живой звук.', ARRAY['Шесть групп за вечер','Фудкорт','Электронный билет']::text[], (CURRENT_DATE + 9) + TIME '19:00', 12, 'assets/img/events/event-1.webp', 'published', 17, 18, 4),
  (2, 1, 2, 'Джазовый вечер при свечах', 'Камерный концерт в уютном клубе: джазовые стандарты и импровизации.', ARRAY['Камерный зал','Меню от бара','Заказ столиков']::text[], (CURRENT_DATE + 3) + TIME '20:00', 18, 'assets/img/events/event-2.webp', 'published', 8, 10, 2),
  (3, 1, 3, 'Симфонический оркестр: Бетховен', 'Вечер классики в исполнении симфонического оркестра.', ARRAY['Продолжительность 2 часа','Антракт','Гардероб']::text[], (CURRENT_DATE + 14) + TIME '18:30', 0, 'assets/img/events/event-3.webp', 'published', 14, 14, 4),
  (4, 1, 4, 'Дискотека 90-х: Золотые хиты', 'Грандиозное шоу с участием легендарных артистов прошлого столетия.', ARRAY['Живой звук','Интерактивы','Танцпол']::text[], (CURRENT_DATE + 16) + TIME '20:00', 16, 'assets/img/events/event-4.webp', 'published', 21, 24, 5),
  (5, 1, 5, 'Сольный концерт рэп-исполнителя', 'Презентация нового альбома и главные хиты года.', ARRAY['Световое шоу','Автограф-сессия','Мерч']::text[], (CURRENT_DATE + 20) + TIME '19:30', 14, 'assets/img/events/event-5.webp', 'published', 17, 24, 4),
  (6, 1, 6, 'Акустический вечер под гитару', 'Теплая атмосфера, любимые песни и общение с музыкантом.', ARRAY['Уютная атмосфера','Включен напиток','Малый зал']::text[], (CURRENT_DATE + 5) + TIME '19:00', 12, 'assets/img/events/event-6.webp', 'published', 6, 10, 2),
  (7, 2, 7, 'Лебединое озеро', 'Классический балет Петра Чайковского в постановке академического театра.', ARRAY['Два акта','Живой оркестр','Партер']::text[], (CURRENT_DATE + 24) + TIME '19:00', 6, 'assets/img/events/event-7.webp', 'published', 14, 18, 4),
  (8, 2, 8, 'Ревизор', 'Бессмертная комедия Николая Гоголя в современной режиссуре.', ARRAY['Продолжительность 2.5ч','Антракт','Русский язык']::text[], (CURRENT_DATE + 6) + TIME '18:00', 12, 'assets/img/events/event-8.webp', 'published', 11, 14, 3),
  (9, 2, 9, 'Анна Каренина', 'Драматическая постановка по мотивам великого романа Льва Толстого.', ARRAY['Премьера сезона','Костюмы эпохи','Сильные эмоции']::text[], (CURRENT_DATE + 11) + TIME '18:30', 16, 'assets/img/events/event-9.webp', 'published', 13, 14, 3),
  (10, 2, 10, 'Ромео и Джульетта', 'Вечная история любви на театральной сцене.', ARRAY['Классический сюжет','Яркие декорации','Молодые актеры']::text[], (CURRENT_DATE + 15) + TIME '17:00', 12, 'assets/img/events/event-10.webp', 'published', 10, 14, 2),
  (11, 2, 8, 'За двумя зайцами', 'Комедийная классика о хитростях столичного цирюльника.', ARRAY['Много юмора','Музыкальные номера','Интересный сюжет']::text[], (CURRENT_DATE + 19) + TIME '18:00', 10, 'assets/img/events/event-11.webp', 'published', 11, 14, 3),
  (12, 2, 11, 'Мастер и Маргарита', 'Мистическая драма по культовому произведению М. Булгакова.', ARRAY['Мистика на сцене','Звездный состав','Спецэффекты']::text[], (CURRENT_DATE + 22) + TIME '19:00', 16, 'assets/img/events/event-12.webp', 'published', 14, 14, 4),
  (13, 3, 12, 'Стендап-вечер: Новые шутки', 'Сборный стендап-концерт: пять комиков обкатывают новый материал.', ARRAY['Пять комиков','Бар работает весь вечер','18+']::text[], (CURRENT_DATE + 2) + TIME '20:00', 18, 'assets/img/events/event-13.webp', 'published', NULL, NULL, NULL),
  (14, 3, 13, 'Сольный стендап-концерт', 'Часовая программа известного комика с проверенными шутками.', ARRAY['Новая программа','Интерактив','Автограф']::text[], (CURRENT_DATE + 8) + TIME '21:00', 18, 'assets/img/events/event-14.webp', 'published', NULL, NULL, NULL),
  (15, 3, 14, 'Открытый микрофон', 'Начинающие и опытные комики проверяют свежий юмор.', ARRAY['Доступная цена','Много участников','Свежий юмор']::text[], (CURRENT_DATE + 4) + TIME '20:00', 18, 'assets/img/events/event-15.webp', 'published', NULL, NULL, NULL),
  (16, 3, 15, 'Черный стендап', 'Юмор без цензуры и границ для любителей жестких шуток.', ARRAY['Строго 18+','Без цензуры','Энергичный вечер']::text[], (CURRENT_DATE + 13) + TIME '22:00', 18, 'assets/img/events/event-16.webp', 'published', NULL, NULL, NULL),
  (17, 4, 16, 'Золотой ключик, или Приключения Буратино', 'Добрая сказка для всей семьи.', ARRAY['Подходит детям от 3 лет','Продолжительность 1ч','Фото с героями']::text[], (CURRENT_DATE + 8) + TIME '12:00', 3, 'assets/img/events/event-17.webp', 'published', 10, 10, 2),
  (18, 4, 3, 'Ледяное сердце. Новогоднее шоу', 'Интерактивный шоу-спектакль по мотивам любимой сказки.', ARRAY['Интерактив','Подарок каждому','Хороводы']::text[], (CURRENT_DATE + 80) + TIME '14:00', 0, 'assets/img/events/event-18.webp', 'published', 17, 18, 4),
  (19, 4, 17, 'Цирк Шапито: Планета чудес', 'Яркое представление с акробатами, иллюзионистами и дрессированными животными.', ARRAY['Купол цирка','Яркие костюмы','Сладкая вата']::text[], (CURRENT_DATE + 7) + TIME '15:00', 0, 'assets/img/events/event-19.webp', 'published', 19, 18, 5),
  (20, 4, 18, 'Интерактивное шоу мыльных пузырей', 'Невероятное зрелище для детей и взрослых.', ARRAY['Огромные пузыри','Шоу фокусов','Участие детей']::text[], (CURRENT_DATE + 12) + TIME '12:00', 0, 'assets/img/events/event-20.webp', 'published', 11, 14, 3),
  (21, 5, 19, 'Чарынский каньон и Долина замков', 'Однодневный тур к главному каньону Казахстана.', ARRAY['Выезд в 07:00','Комфортный автобус','Гид']::text[], (CURRENT_DATE + 7) + TIME '07:00', 0, 'assets/img/events/event-21.webp', 'published', NULL, NULL, NULL),
  (22, 5, 20, 'Тур на Кольсайские озера и Каинды', 'Поездка к высокогорным жемчужинам Тянь-Шаня.', ARRAY['Два озера','Фотосессия','Обед включен']::text[], (CURRENT_DATE + 10) + TIME '06:00', 0, 'assets/img/events/event-22.webp', 'published', NULL, NULL, NULL),
  (23, 5, 21, 'Поход на Кок Жайляу', 'Легкий горный хайкинг с инструктором.', ARRAY['Свежий воздух','Красивые виды','Группа до 15 человек']::text[], (CURRENT_DATE + 5) + TIME '08:00', 10, 'assets/img/events/event-23.webp', 'published', NULL, NULL, NULL),
  (24, 5, 22, 'Тур в Тургеньские водопады', 'Поездка в живощелище с посещением водопадов и страусиной фермы.', ARRAY['Водопады','Обед на природе','Трансфер']::text[], (CURRENT_DATE + 15) + TIME '08:30', 0, 'assets/img/events/event-24.webp', 'published', NULL, NULL, NULL),
  (25, 6, 1, 'Almaty Open: теннисный турнир', 'Международный теннисный турнир в Алматы.', ARRAY['Матчи сетки','Крытый корт','Парковка']::text[], (CURRENT_DATE + 21) + TIME '14:00', 6, 'assets/img/events/event-25.webp', 'published', 17, 24, 4),
  (26, 6, 4, 'Матч КХЛ: Барыс против соперников', 'Динамичный и зрелищный хоккейный матч.', ARRAY['Ледовая арена','Фан-зона','Эмоции']::text[], (CURRENT_DATE + 4) + TIME '19:00', 6, 'assets/img/events/event-26.webp', 'published', 21, 24, 5),
  (27, 6, 22, 'Футбол: КПЛ Турнир сезона', 'Важнейший футбольный матч за лидерство в таблице.', ARRAY['Открытый стадион','Поддержка трибун','Дерби']::text[], (CURRENT_DATE + 12) + TIME '18:00', 6, 'assets/img/events/event-27.webp', 'published', 25, 24, 6),
  (28, 7, 23, 'Выставка «Свет и цвет»', 'Выставка живописи от импрессионизма до инсталляций.', ARRAY['Более 80 работ','Аудиогид','Весь день']::text[], (CURRENT_DATE + 5) + TIME '11:00', 0, 'assets/img/events/event-28.webp', 'published', NULL, NULL, NULL),
  (29, 8, 24, 'Квест «Побег из бункера»', 'Командный квест на 60 минут: ищите улики и шифры.', ARRAY['До 6 человек','Для новичков','Инструктор']::text[], (CURRENT_DATE + 4) + TIME '18:00', 10, 'assets/img/events/event-29.webp', 'published', NULL, NULL, NULL),
  (30, 7, 25, 'Интерактивный музей робототехники', 'Выставка современных технологий, роботов и VR-игр.', ARRAY['Зоны виртуальной реальности','Мастер-классы','Для всех']::text[], (CURRENT_DATE + 6) + TIME '10:00', 0, 'assets/img/events/event-30.webp', 'published', NULL, NULL, NULL),
  (31, 1, 1, 'Рок-фестиваль «Алатау Рок. Прелюдия»', 'Разогревающий вечер перед главным фестивалем сезона.', ARRAY['Три группы','Открытая сцена','Фуд-корт']::text[], (CURRENT_DATE + -30) + TIME '19:00', 12, 'assets/img/events/event-1.webp', 'published', 17, 18, 4),
  (32, 1, 2, 'Джазовый вечер: осенняя сессия', 'Камерный джаз и импровизации в тёплой атмосфере.', ARRAY['Живой квартет','Авторские коктейли','Столики']::text[], (CURRENT_DATE + -21) + TIME '20:00', 18, 'assets/img/events/event-2.webp', 'published', 7, 10, 2),
  (33, 5, 19, 'Тур на Медеу и Шымбулак', 'Однодневная поездка на каток и канатную дорогу.', ARRAY['Трансфер','Гид','Подъём на канатке']::text[], (CURRENT_DATE + -18) + TIME '09:00', 0, 'assets/img/events/event-24.webp', 'published', NULL, NULL, NULL),
  (34, 2, 9, 'Гамлет. Премьера сезона', 'Трагедия Шекспира в современной интерпретации.', ARRAY['Премьера','Антракт','Живая музыка']::text[], (CURRENT_DATE + -14) + TIME '18:30', 16, 'assets/img/events/event-9.webp', 'published', 13, 14, 3),
  (35, 3, 13, 'Стендап: осенний бенефис', 'Бенефис резидентов клуба с новым материалом.', ARRAY['Пять комиков','Бар','18+']::text[], (CURRENT_DATE + -10) + TIME '21:00', 18, 'assets/img/events/event-14.webp', 'published', NULL, NULL, NULL),
  (36, 6, 22, 'Футбол: Кубок Казахстана', 'Матч 1/4 финала Кубка Казахстана по футболу.', ARRAY['Фан-зона','Трибуны','Дерби']::text[], (CURRENT_DATE + -7) + TIME '18:00', 6, 'assets/img/events/event-27.webp', 'published', 21, 24, 5);
INSERT INTO ticket_types (id, event_id, name, price, quantity, sold) VALUES
  (1, 1, 'Стандарт', 15000, 234, 0),
  (2, 1, 'VIP', 35000, 72, 0),
  (3, 2, 'Стандарт', 5000, 60, 0),
  (4, 2, 'VIP', 9000, 20, 0),
  (5, 3, 'Стандарт', 6000, 140, 0),
  (6, 3, 'VIP', 12000, 56, 0),
  (7, 4, 'Стандарт', 12000, 384, 0),
  (8, 4, 'VIP', 28000, 120, 0),
  (9, 5, 'Стандарт', 9000, 312, 0),
  (10, 5, 'VIP', 22000, 96, 0),
  (11, 6, 'Стандарт', 4000, 40, 0),
  (12, 6, 'VIP', 7500, 20, 0),
  (13, 7, 'Стандарт', 20000, 180, 0),
  (14, 7, 'VIP', 45000, 72, 0),
  (15, 8, 'Стандарт', 4500, 112, 0),
  (16, 8, 'VIP', 8000, 42, 0),
  (17, 9, 'Стандарт', 7000, 140, 0),
  (18, 9, 'VIP', 15000, 42, 0),
  (19, 10, 'Стандарт', 5000, 112, 0),
  (20, 10, 'VIP', 10000, 28, 0),
  (21, 11, 'Стандарт', 5500, 112, 0),
  (22, 11, 'VIP', 11000, 42, 0),
  (23, 12, 'Стандарт', 11000, 140, 0),
  (24, 12, 'VIP', 24000, 56, 0),
  (25, 13, 'Стандарт', 3700, 84, 0),
  (26, 13, 'VIP', 6000, 36, 0),
  (27, 14, 'Стандарт', 6000, 63, 0),
  (28, 14, 'VIP', 12000, 27, 0),
  (29, 15, 'Стандарт', 2000, 49, 0),
  (30, 15, 'VIP', 4000, 21, 0),
  (31, 16, 'Стандарт', 4500, 56, 0),
  (32, 16, 'VIP', 8500, 24, 0),
  (33, 17, 'Стандарт', 5900, 80, 0),
  (34, 17, 'VIP', 8000, 20, 0),
  (35, 18, 'Стандарт', 10000, 234, 0),
  (36, 18, 'VIP', 18000, 72, 0),
  (37, 19, 'Стандарт', 4000, 252, 0),
  (38, 19, 'VIP', 9000, 90, 0),
  (39, 20, 'Стандарт', 3500, 112, 0),
  (40, 20, 'VIP', 7000, 42, 0),
  (41, 21, 'Стандарт', 19000, 28, 0),
  (42, 21, 'VIP', 30000, 12, 0),
  (43, 22, 'Стандарт', 24000, 31, 0),
  (44, 22, 'VIP', 38000, 14, 0),
  (45, 23, 'Стандарт', 6000, 21, 0),
  (46, 23, 'VIP', 12000, 9, 0),
  (47, 24, 'Стандарт', 15000, 25, 0),
  (48, 24, 'VIP', 25000, 10, 0),
  (49, 25, 'Стандарт', 4000, 312, 0),
  (50, 25, 'VIP', 15000, 96, 0),
  (51, 26, 'Стандарт', 3000, 384, 0),
  (52, 26, 'VIP', 8000, 120, 0),
  (53, 27, 'Стандарт', 2000, 456, 0),
  (54, 27, 'VIP', 6000, 144, 0),
  (55, 28, 'Стандарт', 2500, 140, 0),
  (56, 28, 'VIP', 5000, 60, 0),
  (57, 29, 'Стандарт', 10000, 21, 0),
  (58, 29, 'VIP', 16000, 9, 0),
  (59, 30, 'Стандарт', 3000, 105, 0),
  (60, 30, 'VIP', 6000, 45, 0),
  (61, 31, 'Стандарт', 12000, 234, 0),
  (62, 31, 'VIP', 28000, 72, 0),
  (63, 32, 'Стандарт', 4500, 50, 0),
  (64, 32, 'VIP', 8000, 20, 0),
  (65, 33, 'Стандарт', 14000, 28, 0),
  (66, 33, 'VIP', 22000, 12, 0),
  (67, 34, 'Стандарт', 6500, 140, 0),
  (68, 34, 'VIP', 14000, 42, 0),
  (69, 35, 'Стандарт', 5000, 63, 0),
  (70, 35, 'VIP', 10000, 27, 0),
  (71, 36, 'Стандарт', 2000, 384, 0),
  (72, 36, 'VIP', 6000, 120, 0);
-- места зала: «Рок-фестиваль «Алатау Рок»» (17 рядов × 18 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 1, CASE WHEN r <= 4 THEN 2 ELSE 1 END, r, n
FROM generate_series(1, 17) AS r, generate_series(1, 18) AS n;
-- места зала: «Джазовый вечер при свечах» (8 рядов × 10 мест, первые 2 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 2, CASE WHEN r <= 2 THEN 4 ELSE 3 END, r, n
FROM generate_series(1, 8) AS r, generate_series(1, 10) AS n;
-- места зала: «Симфонический оркестр: Бетховен» (14 рядов × 14 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 3, CASE WHEN r <= 4 THEN 6 ELSE 5 END, r, n
FROM generate_series(1, 14) AS r, generate_series(1, 14) AS n;
-- места зала: «Дискотека 90-х: Золотые хиты» (21 рядов × 24 мест, первые 5 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 4, CASE WHEN r <= 5 THEN 8 ELSE 7 END, r, n
FROM generate_series(1, 21) AS r, generate_series(1, 24) AS n;
-- места зала: «Сольный концерт рэп-исполнителя» (17 рядов × 24 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 5, CASE WHEN r <= 4 THEN 10 ELSE 9 END, r, n
FROM generate_series(1, 17) AS r, generate_series(1, 24) AS n;
-- места зала: «Акустический вечер под гитару» (6 рядов × 10 мест, первые 2 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 6, CASE WHEN r <= 2 THEN 12 ELSE 11 END, r, n
FROM generate_series(1, 6) AS r, generate_series(1, 10) AS n;
-- места зала: «Лебединое озеро» (14 рядов × 18 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 7, CASE WHEN r <= 4 THEN 14 ELSE 13 END, r, n
FROM generate_series(1, 14) AS r, generate_series(1, 18) AS n;
-- места зала: «Ревизор» (11 рядов × 14 мест, первые 3 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 8, CASE WHEN r <= 3 THEN 16 ELSE 15 END, r, n
FROM generate_series(1, 11) AS r, generate_series(1, 14) AS n;
-- места зала: «Анна Каренина» (13 рядов × 14 мест, первые 3 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 9, CASE WHEN r <= 3 THEN 18 ELSE 17 END, r, n
FROM generate_series(1, 13) AS r, generate_series(1, 14) AS n;
-- места зала: «Ромео и Джульетта» (10 рядов × 14 мест, первые 2 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 10, CASE WHEN r <= 2 THEN 20 ELSE 19 END, r, n
FROM generate_series(1, 10) AS r, generate_series(1, 14) AS n;
-- места зала: «За двумя зайцами» (11 рядов × 14 мест, первые 3 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 11, CASE WHEN r <= 3 THEN 22 ELSE 21 END, r, n
FROM generate_series(1, 11) AS r, generate_series(1, 14) AS n;
-- места зала: «Мастер и Маргарита» (14 рядов × 14 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 12, CASE WHEN r <= 4 THEN 24 ELSE 23 END, r, n
FROM generate_series(1, 14) AS r, generate_series(1, 14) AS n;
-- места зала: «Золотой ключик, или Приключения Буратино» (10 рядов × 10 мест, первые 2 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 17, CASE WHEN r <= 2 THEN 34 ELSE 33 END, r, n
FROM generate_series(1, 10) AS r, generate_series(1, 10) AS n;
-- места зала: «Ледяное сердце. Новогоднее шоу» (17 рядов × 18 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 18, CASE WHEN r <= 4 THEN 36 ELSE 35 END, r, n
FROM generate_series(1, 17) AS r, generate_series(1, 18) AS n;
-- места зала: «Цирк Шапито: Планета чудес» (19 рядов × 18 мест, первые 5 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 19, CASE WHEN r <= 5 THEN 38 ELSE 37 END, r, n
FROM generate_series(1, 19) AS r, generate_series(1, 18) AS n;
-- места зала: «Интерактивное шоу мыльных пузырей» (11 рядов × 14 мест, первые 3 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 20, CASE WHEN r <= 3 THEN 40 ELSE 39 END, r, n
FROM generate_series(1, 11) AS r, generate_series(1, 14) AS n;
-- места зала: «Almaty Open: теннисный турнир» (17 рядов × 24 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 25, CASE WHEN r <= 4 THEN 50 ELSE 49 END, r, n
FROM generate_series(1, 17) AS r, generate_series(1, 24) AS n;
-- места зала: «Матч КХЛ: Барыс против соперников» (21 рядов × 24 мест, первые 5 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 26, CASE WHEN r <= 5 THEN 52 ELSE 51 END, r, n
FROM generate_series(1, 21) AS r, generate_series(1, 24) AS n;
-- места зала: «Футбол: КПЛ Турнир сезона» (25 рядов × 24 мест, первые 6 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 27, CASE WHEN r <= 6 THEN 54 ELSE 53 END, r, n
FROM generate_series(1, 25) AS r, generate_series(1, 24) AS n;
-- места зала: «Рок-фестиваль «Алатау Рок. Прелюдия»» (17 рядов × 18 мест, первые 4 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 31, CASE WHEN r <= 4 THEN 62 ELSE 61 END, r, n
FROM generate_series(1, 17) AS r, generate_series(1, 18) AS n;
-- места зала: «Джазовый вечер: осенняя сессия» (7 рядов × 10 мест, первые 2 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 32, CASE WHEN r <= 2 THEN 64 ELSE 63 END, r, n
FROM generate_series(1, 7) AS r, generate_series(1, 10) AS n;
-- места зала: «Гамлет. Премьера сезона» (13 рядов × 14 мест, первые 3 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 34, CASE WHEN r <= 3 THEN 68 ELSE 67 END, r, n
FROM generate_series(1, 13) AS r, generate_series(1, 14) AS n;
-- места зала: «Футбол: Кубок Казахстана» (21 рядов × 24 мест, первые 5 — VIP)
INSERT INTO event_seats (event_id, ticket_type_id, row_no, seat_no)
SELECT 36, CASE WHEN r <= 5 THEN 72 ELSE 71 END, r, n
FROM generate_series(1, 21) AS r, generate_series(1, 24) AS n;
INSERT INTO bookings (id, code, user_id, event_id, status, total, phone, created_at, cancelled_at) VALUES
  (1, 'BT6RAFHUG6', 7, 31, 'confirmed', 36000, '+77055556677', (CURRENT_DATE + -42) + TIME '15:06', NULL),
  (2, 'BT2EXFUU7K', 3, 31, 'confirmed', 12000, '+77011112233', (CURRENT_DATE + -38) + TIME '14:10', NULL),
  (3, 'BTS48BQJDG', 9, 31, 'confirmed', 80000, '+77077778899', (CURRENT_DATE + -40) + TIME '09:54', NULL),
  (4, 'BTS3V835NU', 6, 31, 'confirmed', 36000, '+77044445566', (CURRENT_DATE + -34) + TIME '11:38', NULL),
  (5, 'BTCUW7G6S6', 9, 32, 'confirmed', 13500, '+77077778899', (CURRENT_DATE + -31) + TIME '18:50', NULL),
  (6, 'BTZGN4K6AF', 10, 32, 'confirmed', 9000, '+77088889900', (CURRENT_DATE + -35) + TIME '13:16', NULL),
  (7, 'BTCTYKAW9J', 4, 32, 'confirmed', 13500, '+77022223344', (CURRENT_DATE + -25) + TIME '21:51', NULL),
  (8, 'BTKN2AG2ED', 3, 32, 'confirmed', 29500, '+77011112233', (CURRENT_DATE + -35) + TIME '15:50', NULL),
  (9, 'BT97LKP5X7', 8, 32, 'confirmed', 9000, '+77066667788', (CURRENT_DATE + -32) + TIME '10:44', NULL),
  (10, 'BTN8BJPJLM', 5, 32, 'confirmed', 12500, '+77033334455', (CURRENT_DATE + -30) + TIME '12:23', NULL),
  (11, 'BT4U7MW86H', 8, 33, 'confirmed', 28000, '+77066667788', (CURRENT_DATE + -23) + TIME '21:04', NULL),
  (12, 'BTX4MBYLYP', 6, 33, 'confirmed', 14000, '+77044445566', (CURRENT_DATE + -21) + TIME '15:56', NULL),
  (13, 'BTUTJGSG5L', 3, 33, 'confirmed', 42000, '+77011112233', (CURRENT_DATE + -33) + TIME '19:05', NULL),
  (14, 'BTGWTEUWLS', 4, 33, 'confirmed', 14000, '+77022223344', (CURRENT_DATE + -33) + TIME '18:49', NULL),
  (15, 'BTC3WP75HZ', 8, 34, 'confirmed', 41000, '+77066667788', (CURRENT_DATE + -17) + TIME '18:16', NULL),
  (16, 'BTXUHV4WBX', 2, 34, 'confirmed', 19500, '+77000000002', (CURRENT_DATE + -28) + TIME '14:27', NULL),
  (17, 'BTVB5JY422', 9, 34, 'confirmed', 20500, '+77077778899', (CURRENT_DATE + -26) + TIME '18:55', NULL),
  (18, 'BT3SKQBBT8', 10, 34, 'confirmed', 6500, '+77088889900', (CURRENT_DATE + -19) + TIME '18:19', NULL),
  (19, 'BTSXWDAR8D', 3, 34, 'confirmed', 33500, '+77011112233', (CURRENT_DATE + -27) + TIME '12:47', NULL),
  (20, 'BT78VNL4K9', 7, 35, 'confirmed', 10000, '+77055556677', (CURRENT_DATE + -16) + TIME '18:33', NULL),
  (21, 'BTCMFVZSJG', 5, 35, 'confirmed', 15000, '+77033334455', (CURRENT_DATE + -21) + TIME '11:33', NULL),
  (22, 'BT2LGFK2XS', 6, 35, 'confirmed', 5000, '+77044445566', (CURRENT_DATE + -22) + TIME '15:16', NULL),
  (23, 'BTUUYJ2NA8', 4, 35, 'confirmed', 25000, '+77022223344', (CURRENT_DATE + -25) + TIME '09:35', NULL),
  (24, 'BTKLBHAZEZ', 10, 35, 'confirmed', 35000, '+77088889900', (CURRENT_DATE + -24) + TIME '18:16', NULL),
  (25, 'BTHY89HRY7', 5, 36, 'confirmed', 2000, '+77033334455', (CURRENT_DATE + -21) + TIME '17:29', NULL),
  (26, 'BTXW93WMN7', 4, 36, 'confirmed', 10000, '+77022223344', (CURRENT_DATE + -17) + TIME '13:26', NULL),
  (27, 'BTK6J5TXHW', 2, 36, 'confirmed', 4000, '+77000000002', (CURRENT_DATE + -15) + TIME '20:54', NULL),
  (28, 'BTKHTU733B', 9, 36, 'confirmed', 6000, '+77077778899', (CURRENT_DATE + -12) + TIME '13:13', NULL),
  (29, 'BTYXD3MATS', 10, 36, 'confirmed', 4000, '+77088889900', (CURRENT_DATE + -20) + TIME '20:59', NULL),
  (30, 'BTACQHTWBP', 8, 36, 'confirmed', 4000, '+77066667788', (CURRENT_DATE + -22) + TIME '21:46', NULL),
  (31, 'BTVF4JGBT4', 2, 3, 'confirmed', 18000, '+77000000002', (CURRENT_DATE + -1) + TIME '18:28', NULL),
  (32, 'BTXYW8S9WS', 2, 18, 'confirmed', 10000, '+77000000002', (CURRENT_DATE + -17) + TIME '11:22', NULL),
  (33, 'BTZS7NZT3V', 2, 23, 'confirmed', 6000, '+77000000002', (CURRENT_DATE + -5) + TIME '17:19', NULL),
  (34, 'BTV8FW9WXZ', 2, 7, 'confirmed', 20000, '+77000000002', (CURRENT_DATE + -14) + TIME '13:19', NULL),
  (35, 'BTPB7RP5JP', 3, 18, 'confirmed', 30000, '+77011112233', (CURRENT_DATE + -9) + TIME '10:55', NULL),
  (36, 'BTWZ3NKKKJ', 3, 28, 'confirmed', 2500, '+77011112233', (CURRENT_DATE + -16) + TIME '18:15', NULL),
  (37, 'BTTYJ7LMDM', 3, 26, 'confirmed', 6000, '+77011112233', (CURRENT_DATE + -2) + TIME '09:58', NULL),
  (38, 'BTF74KWKC8', 4, 21, 'confirmed', 98000, '+77022223344', (CURRENT_DATE + -1) + TIME '12:38', NULL),
  (39, 'BTBLNF55NL', 4, 20, 'cancelled', 10500, '+77022223344', (CURRENT_DATE + -12) + TIME '18:21', (CURRENT_DATE + -11) + TIME '12:00'),
  (40, 'BT557ZPV68', 4, 16, 'confirmed', 4500, '+77022223344', (CURRENT_DATE + -16) + TIME '20:20', NULL),
  (41, 'BTYLHMP5N5', 4, 30, 'confirmed', 15000, '+77022223344', (CURRENT_DATE + -7) + TIME '20:58', NULL),
  (42, 'BTGKQY72DW', 5, 5, 'confirmed', 62000, '+77033334455', (CURRENT_DATE + -12) + TIME '19:07', NULL),
  (43, 'BTGTUCFCE6', 5, 21, 'confirmed', 38000, '+77033334455', (CURRENT_DATE + -3) + TIME '19:21', NULL),
  (44, 'BTBKWJBG3F', 5, 29, 'confirmed', 20000, '+77033334455', (CURRENT_DATE + -19) + TIME '15:41', NULL),
  (45, 'BTEHXKV8RW', 5, 30, 'confirmed', 3000, '+77033334455', (CURRENT_DATE + -9) + TIME '15:39', NULL),
  (46, 'BTC9RM6NH8', 5, 26, 'confirmed', 3000, '+77033334455', (CURRENT_DATE + -13) + TIME '16:38', NULL),
  (47, 'BTRWT5BYLH', 6, 17, 'confirmed', 17700, '+77044445566', (CURRENT_DATE + -2) + TIME '15:43', NULL),
  (48, 'BTHG43ARND', 6, 1, 'confirmed', 15000, '+77044445566', (CURRENT_DATE + -19) + TIME '10:23', NULL),
  (49, 'BTFSLCPH6C', 6, 16, 'confirmed', 30500, '+77044445566', (CURRENT_DATE + -6) + TIME '15:48', NULL),
  (50, 'BT8DUFLETP', 6, 7, 'confirmed', 60000, '+77044445566', (CURRENT_DATE + -15) + TIME '19:28', NULL),
  (51, 'BTR9DYQ37F', 7, 20, 'confirmed', 10500, '+77055556677', (CURRENT_DATE + -3) + TIME '18:20', NULL),
  (52, 'BT6MLRLNX3', 7, 21, 'cancelled', 38000, '+77055556677', (CURRENT_DATE + -14) + TIME '18:24', (CURRENT_DATE + -13) + TIME '12:00'),
  (53, 'BTKWM9HJA2', 7, 2, 'confirmed', 28000, '+77055556677', (CURRENT_DATE + -6) + TIME '14:00', NULL),
  (54, 'BTXYFBSRH2', 7, 16, 'confirmed', 13500, '+77055556677', (CURRENT_DATE + -16) + TIME '21:22', NULL),
  (55, 'BTM7GR8L8H', 8, 20, 'confirmed', 3500, '+77066667788', (CURRENT_DATE + -18) + TIME '15:47', NULL),
  (56, 'BT4SB6UK2A', 8, 22, 'cancelled', 72000, '+77066667788', (CURRENT_DATE + -20) + TIME '14:50', (CURRENT_DATE + -19) + TIME '12:00'),
  (57, 'BT2T66VS64', 8, 19, 'confirmed', 4000, '+77066667788', (CURRENT_DATE + -4) + TIME '13:50', NULL),
  (58, 'BTQWLGQ2JX', 8, 6, 'confirmed', 11500, '+77066667788', (CURRENT_DATE + -11) + TIME '16:00', NULL),
  (59, 'BTRMVCNVL5', 9, 20, 'confirmed', 7000, '+77077778899', (CURRENT_DATE + -18) + TIME '14:26', NULL),
  (60, 'BTCXV4QUYY', 9, 18, 'confirmed', 30000, '+77077778899', (CURRENT_DATE + -13) + TIME '16:02', NULL),
  (61, 'BTZR2YBGRP', 9, 10, 'confirmed', 10000, '+77077778899', (CURRENT_DATE + -1) + TIME '18:01', NULL),
  (62, 'BTHP3H7YG4', 10, 20, 'confirmed', 3500, '+77088889900', (CURRENT_DATE + -17) + TIME '20:18', NULL),
  (63, 'BTXK74GGN9', 10, 13, 'confirmed', 3700, '+77088889900', (CURRENT_DATE + -1) + TIME '17:34', NULL),
  (64, 'BTK67G5JFB', 10, 16, 'confirmed', 4500, '+77088889900', (CURRENT_DATE + -4) + TIME '21:03', NULL),
  (65, 'BTYGD4M5ES', 10, 27, 'confirmed', 4000, '+77088889900', (CURRENT_DATE + -3) + TIME '10:49', NULL);
-- занятые места проданных билетов
UPDATE event_seats s SET booking_id = v.b
FROM (VALUES
  (31, 14, 16, 1),
  (31, 14, 17, 1),
  (31, 14, 18, 1),
  (31, 10, 12, 2),
  (31, 6, 14, 3),
  (31, 6, 15, 3),
  (31, 4, 13, 3),
  (31, 4, 14, 3),
  (31, 15, 16, 4),
  (31, 15, 17, 4),
  (31, 15, 18, 4),
  (32, 6, 7, 5),
  (32, 6, 8, 5),
  (32, 6, 9, 5),
  (32, 5, 8, 6),
  (32, 5, 9, 6),
  (32, 4, 2, 7),
  (32, 4, 3, 7),
  (32, 4, 4, 7),
  (32, 7, 5, 8),
  (32, 7, 6, 8),
  (32, 7, 7, 8),
  (32, 2, 7, 8),
  (32, 2, 8, 8),
  (32, 5, 2, 9),
  (32, 5, 3, 9),
  (32, 3, 9, 10),
  (32, 1, 8, 10),
  (34, 9, 13, 15),
  (34, 9, 14, 15),
  (34, 2, 10, 15),
  (34, 2, 11, 15),
  (34, 4, 5, 16),
  (34, 4, 6, 16),
  (34, 4, 7, 16),
  (34, 12, 6, 17),
  (34, 3, 11, 17),
  (34, 12, 11, 18),
  (34, 12, 1, 19),
  (34, 12, 2, 19),
  (34, 12, 3, 19),
  (34, 3, 14, 19),
  (36, 15, 21, 25),
  (36, 11, 11, 26),
  (36, 11, 12, 26),
  (36, 4, 17, 26),
  (36, 18, 7, 27),
  (36, 18, 8, 27),
  (36, 13, 11, 28),
  (36, 13, 12, 28),
  (36, 13, 13, 28),
  (36, 12, 14, 29),
  (36, 12, 15, 29),
  (36, 21, 11, 30),
  (36, 21, 12, 30),
  (3, 12, 4, 31),
  (3, 2, 12, 31),
  (18, 12, 11, 32),
  (7, 13, 18, 34),
  (18, 11, 4, 35),
  (18, 11, 5, 35),
  (18, 11, 6, 35),
  (26, 11, 5, 37),
  (26, 11, 6, 37),
  (5, 9, 12, 42),
  (5, 9, 13, 42),
  (5, 4, 5, 42),
  (5, 4, 6, 42),
  (26, 16, 14, 46),
  (17, 5, 5, 47),
  (17, 5, 6, 47),
  (17, 5, 7, 47),
  (1, 12, 13, 48),
  (7, 5, 7, 50),
  (7, 5, 8, 50),
  (7, 5, 9, 50),
  (20, 6, 9, 51),
  (20, 6, 10, 51),
  (20, 6, 11, 51),
  (2, 3, 3, 53),
  (2, 3, 4, 53),
  (2, 1, 8, 53),
  (2, 1, 9, 53),
  (20, 9, 12, 55),
  (19, 13, 3, 57),
  (6, 4, 4, 58),
  (6, 2, 7, 58),
  (20, 9, 8, 59),
  (20, 9, 9, 59),
  (18, 5, 10, 60),
  (18, 5, 11, 60),
  (18, 5, 12, 60),
  (10, 9, 10, 61),
  (10, 9, 11, 61),
  (20, 5, 2, 62),
  (27, 21, 16, 65),
  (27, 21, 17, 65)
) AS v(e, r, n, b)
WHERE s.event_id = v.e AND s.row_no = v.r AND s.seat_no = v.n;
INSERT INTO booking_items (booking_id, ticket_type_id, quantity, unit_price) VALUES
  (1, 61, 3, 12000),
  (2, 61, 1, 12000),
  (3, 61, 2, 12000),
  (3, 62, 2, 28000),
  (4, 61, 3, 12000),
  (5, 63, 3, 4500),
  (6, 63, 2, 4500),
  (7, 63, 3, 4500),
  (8, 63, 3, 4500),
  (8, 64, 2, 8000),
  (9, 63, 2, 4500),
  (10, 63, 1, 4500),
  (10, 64, 1, 8000),
  (11, 65, 2, 14000),
  (12, 65, 1, 14000),
  (13, 65, 3, 14000),
  (14, 65, 1, 14000),
  (15, 67, 2, 6500),
  (15, 68, 2, 14000),
  (16, 67, 3, 6500),
  (17, 67, 1, 6500),
  (17, 68, 1, 14000),
  (18, 67, 1, 6500),
  (19, 67, 3, 6500),
  (19, 68, 1, 14000),
  (20, 69, 2, 5000),
  (21, 69, 3, 5000),
  (22, 69, 1, 5000),
  (23, 69, 1, 5000),
  (23, 70, 2, 10000),
  (24, 69, 3, 5000),
  (24, 70, 2, 10000),
  (25, 71, 1, 2000),
  (26, 71, 2, 2000),
  (26, 72, 1, 6000),
  (27, 71, 2, 2000),
  (28, 71, 3, 2000),
  (29, 71, 2, 2000),
  (30, 71, 2, 2000),
  (31, 5, 1, 6000),
  (31, 6, 1, 12000),
  (32, 35, 1, 10000),
  (33, 45, 1, 6000),
  (34, 13, 1, 20000),
  (35, 35, 3, 10000),
  (36, 55, 1, 2500),
  (37, 51, 2, 3000),
  (38, 41, 2, 19000),
  (38, 42, 2, 30000),
  (39, 39, 3, 3500),
  (40, 31, 1, 4500),
  (41, 59, 3, 3000),
  (41, 60, 1, 6000),
  (42, 9, 2, 9000),
  (42, 10, 2, 22000),
  (43, 41, 2, 19000),
  (44, 57, 2, 10000),
  (45, 59, 1, 3000),
  (46, 51, 1, 3000),
  (47, 33, 3, 5900),
  (48, 1, 1, 15000),
  (49, 31, 3, 4500),
  (49, 32, 2, 8500),
  (50, 13, 3, 20000),
  (51, 39, 3, 3500),
  (52, 41, 2, 19000),
  (53, 3, 2, 5000),
  (53, 4, 2, 9000),
  (54, 31, 3, 4500),
  (55, 39, 1, 3500),
  (56, 43, 3, 24000),
  (57, 37, 1, 4000),
  (58, 11, 1, 4000),
  (58, 12, 1, 7500),
  (59, 39, 2, 3500),
  (60, 35, 3, 10000),
  (61, 19, 2, 5000),
  (62, 39, 1, 3500),
  (63, 25, 1, 3700),
  (64, 31, 1, 4500),
  (65, 53, 2, 2000);
INSERT INTO payments (booking_id, method, amount, status, paid_at) VALUES
  (1, 'card', 36000, 'paid', (CURRENT_DATE + -42) + TIME '14:27'),
  (2, 'card', 12000, 'paid', (CURRENT_DATE + -38) + TIME '13:24'),
  (3, 'cash', 80000, 'paid', (CURRENT_DATE + -40) + TIME '13:58'),
  (4, 'card', 36000, 'paid', (CURRENT_DATE + -34) + TIME '20:16'),
  (5, 'kaspi', 13500, 'paid', (CURRENT_DATE + -31) + TIME '09:13'),
  (6, 'card', 9000, 'paid', (CURRENT_DATE + -35) + TIME '12:03'),
  (7, 'kaspi', 13500, 'paid', (CURRENT_DATE + -25) + TIME '10:14'),
  (8, 'card', 29500, 'paid', (CURRENT_DATE + -35) + TIME '11:03'),
  (9, 'kaspi', 9000, 'paid', (CURRENT_DATE + -32) + TIME '20:23'),
  (10, 'cash', 12500, 'paid', (CURRENT_DATE + -30) + TIME '18:34'),
  (11, 'card', 28000, 'paid', (CURRENT_DATE + -23) + TIME '16:06'),
  (12, 'card', 14000, 'paid', (CURRENT_DATE + -21) + TIME '19:39'),
  (13, 'card', 42000, 'paid', (CURRENT_DATE + -33) + TIME '17:33'),
  (14, 'card', 14000, 'paid', (CURRENT_DATE + -33) + TIME '19:39'),
  (15, 'card', 41000, 'paid', (CURRENT_DATE + -17) + TIME '09:18'),
  (16, 'kaspi', 19500, 'paid', (CURRENT_DATE + -28) + TIME '11:06'),
  (17, 'kaspi', 20500, 'paid', (CURRENT_DATE + -26) + TIME '15:14'),
  (18, 'cash', 6500, 'paid', (CURRENT_DATE + -19) + TIME '10:44'),
  (19, 'kaspi', 33500, 'paid', (CURRENT_DATE + -27) + TIME '10:58'),
  (20, 'card', 10000, 'paid', (CURRENT_DATE + -16) + TIME '10:50'),
  (21, 'card', 15000, 'paid', (CURRENT_DATE + -21) + TIME '21:04'),
  (22, 'card', 5000, 'paid', (CURRENT_DATE + -22) + TIME '18:55'),
  (23, 'cash', 25000, 'paid', (CURRENT_DATE + -25) + TIME '20:46'),
  (24, 'card', 35000, 'paid', (CURRENT_DATE + -24) + TIME '15:02'),
  (25, 'card', 2000, 'paid', (CURRENT_DATE + -21) + TIME '11:28'),
  (26, 'kaspi', 10000, 'paid', (CURRENT_DATE + -17) + TIME '17:47'),
  (27, 'card', 4000, 'paid', (CURRENT_DATE + -15) + TIME '09:48'),
  (28, 'card', 6000, 'paid', (CURRENT_DATE + -12) + TIME '21:55'),
  (29, 'kaspi', 4000, 'paid', (CURRENT_DATE + -20) + TIME '13:26'),
  (30, 'cash', 4000, 'paid', (CURRENT_DATE + -22) + TIME '14:35'),
  (31, 'card', 18000, 'paid', (CURRENT_DATE + -1) + TIME '19:53'),
  (32, 'card', 10000, 'paid', (CURRENT_DATE + -17) + TIME '21:28'),
  (33, 'kaspi', 6000, 'paid', (CURRENT_DATE + -5) + TIME '12:59'),
  (34, 'kaspi', 20000, 'paid', (CURRENT_DATE + -14) + TIME '09:26'),
  (35, 'card', 30000, 'paid', (CURRENT_DATE + -9) + TIME '13:09'),
  (36, 'card', 2500, 'paid', (CURRENT_DATE + -16) + TIME '13:40'),
  (37, 'kaspi', 6000, 'paid', (CURRENT_DATE + -2) + TIME '17:10'),
  (38, 'card', 98000, 'paid', (CURRENT_DATE + -1) + TIME '18:25'),
  (39, 'kaspi', 10500, 'refunded', (CURRENT_DATE + -12) + TIME '20:03'),
  (40, 'card', 4500, 'paid', (CURRENT_DATE + -16) + TIME '10:29'),
  (41, 'card', 15000, 'paid', (CURRENT_DATE + -7) + TIME '18:26'),
  (42, 'card', 62000, 'paid', (CURRENT_DATE + -12) + TIME '16:28'),
  (43, 'card', 38000, 'paid', (CURRENT_DATE + -3) + TIME '19:40'),
  (44, 'kaspi', 20000, 'paid', (CURRENT_DATE + -19) + TIME '11:50'),
  (45, 'cash', 3000, 'paid', (CURRENT_DATE + -9) + TIME '09:18'),
  (46, 'cash', 3000, 'paid', (CURRENT_DATE + -13) + TIME '21:49'),
  (47, 'card', 17700, 'paid', (CURRENT_DATE + -2) + TIME '10:50'),
  (48, 'card', 15000, 'paid', (CURRENT_DATE + -19) + TIME '11:27'),
  (49, 'card', 30500, 'paid', (CURRENT_DATE + -6) + TIME '12:17'),
  (50, 'card', 60000, 'paid', (CURRENT_DATE + -15) + TIME '20:29'),
  (51, 'kaspi', 10500, 'paid', (CURRENT_DATE + -3) + TIME '17:39'),
  (52, 'card', 38000, 'refunded', (CURRENT_DATE + -14) + TIME '11:13'),
  (53, 'card', 28000, 'paid', (CURRENT_DATE + -6) + TIME '14:10'),
  (54, 'kaspi', 13500, 'paid', (CURRENT_DATE + -16) + TIME '21:51'),
  (55, 'card', 3500, 'paid', (CURRENT_DATE + -18) + TIME '20:18'),
  (56, 'cash', 72000, 'refunded', (CURRENT_DATE + -20) + TIME '09:56'),
  (57, 'cash', 4000, 'paid', (CURRENT_DATE + -4) + TIME '10:12'),
  (58, 'cash', 11500, 'paid', (CURRENT_DATE + -11) + TIME '16:24'),
  (59, 'kaspi', 7000, 'paid', (CURRENT_DATE + -18) + TIME '10:23'),
  (60, 'cash', 30000, 'paid', (CURRENT_DATE + -13) + TIME '15:04'),
  (61, 'kaspi', 10000, 'paid', (CURRENT_DATE + -1) + TIME '09:23'),
  (62, 'kaspi', 3500, 'paid', (CURRENT_DATE + -17) + TIME '18:42'),
  (63, 'card', 3700, 'paid', (CURRENT_DATE + -1) + TIME '10:17'),
  (64, 'cash', 4500, 'paid', (CURRENT_DATE + -4) + TIME '17:14'),
  (65, 'kaspi', 4000, 'paid', (CURRENT_DATE + -3) + TIME '12:21');
INSERT INTO reviews (user_id, event_id, rating, comment, created_at) VALUES
  (7, 31, 5, 'Рекомендую друзьям!', (CURRENT_DATE + -29) + TIME '13:05'),
  (3, 31, 4, 'Хорошее событие, но на входе была очередь.', (CURRENT_DATE + -29) + TIME '13:34'),
  (9, 31, 5, 'Было здорово, обязательно приду ещё.', (CURRENT_DATE + -29) + TIME '17:07'),
  (6, 31, 4, 'Рекомендую друзьям!', (CURRENT_DATE + -29) + TIME '17:04'),
  (10, 32, 5, 'Очень душевно и профессионально.', (CURRENT_DATE + -20) + TIME '20:14'),
  (4, 32, 4, 'Неплохо, ожидал немного большего.', (CURRENT_DATE + -20) + TIME '16:35'),
  (3, 32, 3, 'Отличная организация, всё понравилось!', (CURRENT_DATE + -20) + TIME '14:50'),
  (8, 32, 3, 'Неплохо, ожидал немного большего.', (CURRENT_DATE + -20) + TIME '21:55'),
  (5, 32, 5, 'Звук и атмосфера на высоте.', (CURRENT_DATE + -20) + TIME '11:10'),
  (8, 33, 4, 'Было здорово, обязательно приду ещё.', (CURRENT_DATE + -17) + TIME '11:12'),
  (6, 33, 4, 'Неплохо, ожидал немного большего.', (CURRENT_DATE + -17) + TIME '17:16'),
  (3, 33, 4, 'Рекомендую друзьям!', (CURRENT_DATE + -17) + TIME '19:07'),
  (4, 33, 5, 'Очень душевно и профессионально.', (CURRENT_DATE + -17) + TIME '15:16'),
  (8, 34, 4, 'Отличная организация, всё понравилось!', (CURRENT_DATE + -13) + TIME '18:41'),
  (2, 34, 3, 'Было здорово, обязательно приду ещё.', (CURRENT_DATE + -13) + TIME '16:23'),
  (9, 34, 4, 'Очень душевно и профессионально.', (CURRENT_DATE + -13) + TIME '12:12'),
  (10, 34, 4, 'Было здорово, обязательно приду ещё.', (CURRENT_DATE + -13) + TIME '21:11'),
  (3, 34, 4, 'Рекомендую друзьям!', (CURRENT_DATE + -13) + TIME '14:30'),
  (5, 35, 5, 'Хорошее событие, но на входе была очередь.', (CURRENT_DATE + -9) + TIME '10:58'),
  (6, 35, 5, 'Рекомендую друзьям!', (CURRENT_DATE + -9) + TIME '19:38'),
  (4, 35, 5, 'Было здорово, обязательно приду ещё.', (CURRENT_DATE + -9) + TIME '11:39'),
  (10, 35, 4, 'Неплохо, ожидал немного большего.', (CURRENT_DATE + -9) + TIME '13:51'),
  (5, 36, 3, 'Очень душевно и профессионально.', (CURRENT_DATE + -6) + TIME '21:34'),
  (2, 36, 5, 'Хорошее событие, но на входе была очередь.', (CURRENT_DATE + -6) + TIME '09:35'),
  (9, 36, 4, 'Отличная организация, всё понравилось!', (CURRENT_DATE + -6) + TIME '14:54'),
  (10, 36, 5, 'Звук и атмосфера на высоте.', (CURRENT_DATE + -6) + TIME '12:46'),
  (8, 36, 5, 'Рекомендую друзьям!', (CURRENT_DATE + -6) + TIME '13:30');
INSERT INTO favorites (user_id, event_id) VALUES
  (2, 11),
  (2, 30),
  (3, 7),
  (3, 10),
  (4, 23),
  (5, 1),
  (5, 2),
  (5, 21),
  (5, 30),
  (6, 4),
  (6, 5),
  (6, 10),
  (6, 15),
  (6, 16),
  (6, 22),
  (7, 4),
  (7, 18),
  (8, 3),
  (8, 22),
  (8, 29),
  (9, 11),
  (10, 1),
  (10, 27);

-- проданные билеты считаются по подтверждённым заказам (единый источник правды)
UPDATE ticket_types tt SET sold = COALESCE((
    SELECT SUM(bi.quantity) FROM booking_items bi
    JOIN bookings b ON b.id = bi.booking_id AND b.status = 'confirmed'
    WHERE bi.ticket_type_id = tt.id), 0);

-- синхронизация последовательностей после вставки с явными id
SELECT setval(pg_get_serial_sequence('roles', 'id'),        (SELECT max(id) FROM roles));
SELECT setval(pg_get_serial_sequence('categories', 'id'),   (SELECT max(id) FROM categories));
SELECT setval(pg_get_serial_sequence('venues', 'id'),       (SELECT max(id) FROM venues));
SELECT setval(pg_get_serial_sequence('users', 'id'),        (SELECT max(id) FROM users));
SELECT setval(pg_get_serial_sequence('events', 'id'),       (SELECT max(id) FROM events));
SELECT setval(pg_get_serial_sequence('ticket_types', 'id'), (SELECT max(id) FROM ticket_types));
SELECT setval(pg_get_serial_sequence('bookings', 'id'),     (SELECT max(id) FROM bookings));
