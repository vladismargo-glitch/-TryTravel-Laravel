<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TryTravel - Контакты</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/contacts.css">
</head>
<body>
    <div class="top-bar">
        <div class="top-bar-content">
            <a href="index.html" class="top-bar-logo" style="text-decoration: none; color: inherit;">
                <div class="logo-icon">T</div>
                <span>TryTravel</span>
            </a>
            <div class="top-bar-contacts">
                <span class="contacts-item">Для туристов: 8 (495) 775-00-00</span>
                <span class="contacts-sep">/</span>
                <span class="contacts-item">Для турагентов: 8 (495) 933-55-77</span>
            </div>
            <a href="personal-account.html" class="personal-cabinet">
                <img src="images/image1.png.png" alt="Личный кабинет" class="personal-cabinet-icon">
                <span>Личный кабинет</span>
            </a>
        </div>
    </div>

    <nav class="navbar">
        <div class="nav-content">
            <ul class="nav-links">
                <li><a href="tours.html">Каталог туров</a></li>
                <li><a href="hot-tours.html">Горящие туры</a></li>
                <li><a href="promotions.html">Акции</a></li>
                <li><a href="newyear-tours.html">Новогодние туры</a></li>
                <li><a href="about.html">О нас</a></li>
                <li><a href="{{ route('contacts.show') }}" aria-current="page" class="contacts-nav-current">Контакты</a></li>
                <li><a href="favorites.html" class="favorites-icon">Избранное</a></li>
            </ul>
        </div>
    </nav>

    <div class="breadcrumbs">
        <a href="index.html">Главная</a> / Контакты
    </div>

    <section class="section contacts-section">
        <h1 class="section-title">Контакты</h1>
        
        <div class="contacts-content">
            <section id="agency-contact" class="contact-panel" aria-labelledby="agency-contact-title">
                <h2 id="agency-contact-title">Написать в агентство</h2>
                @if (session('contact_status'))
                    <p class="contact-status" role="status">{{ session('contact_status') }}</p>
                @endif
                @php($contactValues = array_filter(session()->getOldInput(), 'is_string'))
                <form action="{{ route('contacts.store') }}" method="post" class="contact-form">
                    @csrf
                    <div class="contact-fields">
                        <div>
                            <label for="contact-name">Имя</label>
                            <input id="contact-name" name="name" value="{{ $contactValues['name'] ?? '' }}" autocomplete="name" maxlength="100" required
                                @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                            @error('name') <p class="contact-error" id="contact-name-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="contact-email">Email для ответа</label>
                            <input id="contact-email" name="email" type="email" value="{{ $contactValues['email'] ?? '' }}" autocomplete="email" maxlength="254" required
                                @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
                            @error('email') <p class="contact-error" id="contact-email-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="contact-message">Сообщение</label>
                        <textarea id="contact-message" name="message" rows="4" maxlength="2000" required
                            @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ $contactValues['message'] ?? '' }}</textarea>
                        @error('message') <p class="contact-error" id="contact-message-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button class="site-action-button contact-submit" type="submit">Отправить обращение</button>
                </form>
            </section>

            <div class="address-info">
                <p class="contacts-intro">Будем рады видеть вас в нашем центральном офисе!</p>
                <p><strong>Адрес:</strong> Станция метро: Тульская г. Томск, ул. Большая Тулевская, д. 3</p>
                <p class="address-note">Для прохода не забудьте, пожалуйста, паспорт или другое удостоверение личности с фотографией.</p>
            </div>

            <div class="map-section">
                <h3 class="map-title">Мы на карте</h3>
                <div class="map-container">
                    <img src="images/map.png" alt="Карта" class="map-image">
                </div>
            </div>

            <div class="contact-details">
                <ul class="contact-list">
                    <li>Круглосуточная служба поддержки туристов, которые на данный момент находятся на отдыхе <a href="mailto:trytrevelm@gmail.com">trytrevelm@gmail.com</a></li>
                    <li>8 (495) 642-60-69</li>
                    <li>8 800 775 775 0 (звонок бесплатный с территории России)</li>
                    <li>Пишите на <a href="mailto:trytravelsite@gmail.com">trytravelsite@gmail.com</a> если вам есть, что сказать про работу сайта TryTravel</li>
                    <li><a href="#">Здесь можно оценить работу компании TryTravel</a></li>
                    <li>По вопросам к агентству можно <a href="#agency-contact">отправить обращение</a> через форму на этой странице.</li>
                    <li>По вопросам, связанным с авиабилетами, – <a href="mailto:trytravelhelp@ga.***">trytravelhelp@ga.***</a></li>
                    <li>По вопросам туров, забронированных на trytravel.com, – <a href="mailto:trytravel@gmail.com">trytravel@gmail.com</a> (для туристов)</li>
                    <li>Для агентов: <a href="mailto:trytravelagent@gmail.com">trytravelagent@gmail.com</a></li>
                </ul>
            </div>
        </div>
    </section>

    <section class="newsletter-section">
        <div class="newsletter-content">
            <h2 class="section-title">Получите эксклюзивные предложения</h2>
            <p class="newsletter-description">
                Подпишитесь на нашу рассылку и первыми получайте информацию о спец.акциях и новых направлениях.
            </p>
            <form class="newsletter-form">
                <input type="email" placeholder="Ваш email" required>
                <button type="submit">Подписаться</button>
            </form>
            <div class="newsletter-checkboxes">
                <label class="newsletter-checkbox">
                    <input type="checkbox" required>
                    <span>Даю согласие на обработку персональных данных</span>
                </label>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-content">
            <div>
                <div class="footer-logo">TryTravel</div>
                <p class="footer-description">
                    Премиальные путешествия по всему миру с 2010 года. Мы создаем незабываемые впечатления для наших клиентов.
                </p>
                <div class="social-icons">
                    <div class="social-icon">
                        <img src="images/max-messenger-sign-logo 1.png" alt="WhatsApp">
                    </div>
                    <div class="social-icon">
                        <img src="images/image 211.png" alt="VK">
                    </div>
                    <div class="social-icon">
                        <img src="images/image 212 (1).png" alt="OK">
                    </div>
                    <div class="social-icon">
                        <img src="images/rutube-sign-logo 1.png" alt="Rutube">
                    </div>
                </div>
            </div>
            <div class="footer-column">
                <h4>Направления</h4>
                <ul class="footer-links">
                    <li><a href="#">Европа</a></li>
                    <li><a href="#">Азия</a></li>
                    <li><a href="#">Америка</a></li>
                    <li><a href="#">Африка</a></li>
                    <li><a href="#">Океания</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Компания</h4>
                <ul class="footer-links">
                    <li><a href="about.html">О нас</a></li>
                    <li><a href="#">Команда</a></li>
                    <li><a href="#">Вакансии</a></li>
                    <li><a href="#">Партнеры</a></li>
                    <li><a href="#">Блог</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Контакты</h4>
                <div class="footer-contact-item">
                    <img src="images/Place Marker.png" alt="Location" style="width: 20px; height: 20px; object-fit: contain;">
                    <span>Томск, ул. Прем, 15</span>
                </div>
                <div class="footer-contact-item">
                    <img src="images/Phone.png" alt="Phone" style="width: 20px; height: 20px; object-fit: contain;">
                    <span>+7(148) 833-72-28</span>
                </div>
                <div class="footer-contact-item">
                    <img src="images/Circled Envelope.png" alt="Email" style="width: 20px; height: 20px; object-fit: contain;">
                    <span>ist@gmail.com</span>
                </div>
            </div>
        </div>
        <div class="footer-copyright">
            2025 TryTravel. Все права защищены.
        </div>
    </footer>
</body>
</html>

