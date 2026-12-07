/* Материалы ленты и соцсети. Чтобы добавить материал – допишите объект в список.
   тип – кейсы | статьи | заметки (по нему работают фильтры), т – заголовок, ист – источник (подпись),
   ссылка – куда ведет плитка, картинка – обложка (файл в assets), видео и постер – для плитки с видео,
   свет:1 – светлая обложка (темный текст), секрет:1 – закрытый кейс (без ссылки),
   награды:[{п:'подпись сверху',т:'главное слово',г:'год',цвет:'сер'|'бронза'|'золото'|'фиолет'}] */
window.ЛЕНТА = [
  {тип:'кейсы',т:'Maryjoy – скоро расскажем',ист:'под NDA',секрет:1,картинка:'/assets/cases/maryjoy.webp'},
  {тип:'статьи',т:'Behance, Dribbble и Upwork умерли? Где дизайнеру искать клиентов, по цифрам 2026 года',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/532741-behance-dribbble-i-upwork-umerli-gde-dizayneru-iskat',картинка:'/assets/articles/532741.webp',обложка:1},
  {тип:'статьи',т:'Pantone объявил цвет 2027 года Aqua Splash. Почему не стоит перекрашивать сайт',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/502912-pantone-obyavil-tsvet-2027-goda-aqua-splash-pochemu-ne',картинка:'/assets/articles/502912.webp',обложка:1},
  {тип:'кейсы',т:'Chris Williams Art Gallery – сайт и награда на Behance',ист:'Behance',ссылка:'https://www.behance.net/gallery/257145321/Chris-Williams-Art-Gallery',видео:'/assets/cases/chris.mp4',постер:'/assets/cases/chris-poster.webp',награды:[{п:'награда',т:'Behance',цвет:'золото'}]},
  {тип:'кейсы',т:'LITT – интернет-магазин в Дубае',ист:'dprofile',ссылка:'https://dprofile.ru/case/191937/litt-ecommerce',картинка:'/assets/cases/litt.webp'},
  {тип:'статьи',т:'GTA 6 и веб: чему дизайнеру стоит научиться у самого громкого релиза десятилетия',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/499743-gta-6-i-veb-chemu-dizayneru-stoit-nauchitsya-u-samogo',картинка:'/assets/articles/499743.webp',обложка:1},
  {тип:'статьи',т:'10 кругов правок и проект в минус: бриф, который это останавливает',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/390194-10-krugov-pravok-i-proekt-v-minus-brif-kotoryiy-eto',картинка:'/assets/articles/390194.webp',обложка:1},
  {тип:'кейсы',т:'Atelier #40 – система для модного журнала в ОАЭ',ист:'dprofile',ссылка:'https://dprofile.ru/case/171057/atelier-40',картинка:'/assets/cases/atelier.webp',свет:1},
  {тип:'кейсы',т:'TUD – интернет-магазин',ист:'dprofile',ссылка:'https://dprofile.ru/case/160079/tud-e-commerce',видео:'/assets/cases/tud.mp4',постер:'/assets/cases/tud-poster.webp',награды:[{п:'награда',т:'Behance',цвет:'золото'}]},
  {тип:'статьи',т:'Не хочется открывать Figma: как я вылез из выгорания и не потерял клиентов',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/362712-ne-hochetsya-otkryivat-figma-kak-ya-vyilez-iz-vyigoraniya-i',картинка:'/assets/articles/362712.webp',обложка:1},
  {тип:'статьи',т:'Бесплатное тестовое: когда соглашаться, а когда выставлять счет',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/350935-besplatnoe-testovoe-kogda-soglashatsya-a-kogda-vyistavlyat',картинка:'/assets/articles/350935.webp',обложка:1},
  {тип:'кейсы',т:'pyn.ai – мобильное приложение',ист:'dprofile',ссылка:'https://dprofile.ru/case/188243/pynai-app-design',картинка:'/assets/cases/pyn.webp'},
  {тип:'статьи',т:'Тонешь в переписке с клиентами: как я вернул себе часы на работу',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/286815-tonesh-v-perepiske-s-klientami-kak-ya-vernul-sebe-chasyi-na',картинка:'/assets/articles/286815.webp',обложка:1},
  {тип:'статьи',т:'Работаешь по старой ставке 2 года: как поднять цену постоянным клиентам и не потерять их',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/286795-rabotaesh-po-staroy-stavke-2-goda-kak-podnyat-tsenu',картинка:'/assets/articles/286795.webp',обложка:1},
  {тип:'статьи',т:'Дизайнер пропал на 2 недели: почему бизнес берет поддержку, чтобы так больше не было',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/246296-dizayner-propal-na-2-nedeli-pochemu-biznes-beret-podderjku',картинка:'/assets/articles/246296.webp',обложка:1},
  {тип:'статьи',т:'Клиент не принимает концепцию: мудборд за 20 минут, который одобряют с первого раза',ист:'dsgners',ссылка:'https://dsgners.ru/nikolaev_design/234890-klient-ne-prinimaet-kontseptsiyu-mudbord-za-20-minut',картинка:'/assets/articles/234890.webp',обложка:1}
];

window.СОЦСЕТИ = [
  {н:'dprofile',п:'Портфолио',с:'https://dprofile.ru/nikolaev_design1',внешняя:1},
  {н:'Дизайн будка',п:'Телеграм канал',с:'https://t.me/design_budka',внешняя:1},
  {н:'dsgners',п:'Медиа',с:'https://dsgners.ru/nikolaev_design',внешняя:1}
];
