<?php

/* =========================================
   EVENTSPHERE - ABOUT PAGE
========================================= */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db_connect.php';

include __DIR__ . '/includes/header.php';
?>

<style>

        /* =========================================
           ABOUT PAGE
        ========================================= */

        .about-page {
            background: #f5f7fb;
            color: #333;
        }


        /* =========================================
           HERO
        ========================================= */

        .about-hero {
            min-height: 420px;

            display: flex;
            align-items: center;
            justify-content: center;

            text-align: center;

            padding: 60px 20px;

            background:
                linear-gradient(
                    rgba(0, 0, 0, 0.58),
                    rgba(0, 0, 0, 0.58)
                ),
                url("assets/images/hero.png");

            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;

            color: #ffffff;
        }


        .about-hero-content {
            width: 100%;
            max-width: 850px;
        }


        .about-hero h1 {
            margin: 0 0 18px;

            font-size: 52px;
            font-weight: 700;

            line-height: 1.15;
        }


        .about-hero p {
            max-width: 700px;

            margin: 0 auto;

            font-size: 18px;

            line-height: 1.7;

            opacity: 0.95;
        }


        /* =========================================
           COMMON SECTION
        ========================================= */

        .about-section {
            padding: 70px 20px;
        }


        .about-container {
            width: 100%;
            max-width: 1100px;

            margin: 0 auto;
        }


        /* =========================================
           INTRODUCTION
        ========================================= */

        .about-intro {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 50px;

            align-items: center;
        }


        .about-intro-image img {
            width: 100%;

            height: 380px;

            object-fit: cover;

            border-radius: 15px;

            box-shadow:
                0 10px 30px rgba(0, 0, 0, 0.12);
        }


        .about-intro-content h2 {
            margin: 0 0 20px;

            font-size: 34px;

            color: #222;
        }


        .about-intro-content h2 span {
            color: #007bff;
        }


        .about-intro-content p {
            margin-bottom: 18px;

            line-height: 1.8;

            color: #555;
        }


        /* =========================================
           FEATURES
        ========================================= */

        .section-heading {
            text-align: center;

            margin-bottom: 45px;
        }


        .section-heading h2 {
            margin: 0 0 12px;

            font-size: 34px;

            color: #222;
        }


        .section-heading p {
            max-width: 700px;

            margin: 0 auto;

            color: #666;

            line-height: 1.7;
        }


        .feature-grid {
            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 25px;
        }


        .feature-card {
            background: #ffffff;

            padding: 30px;

            text-align: center;

            border-radius: 14px;

            box-shadow:
                0 8px 25px rgba(0, 0, 0, 0.07);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }


        .feature-card:hover {
            transform: translateY(-6px);

            box-shadow:
                0 14px 30px rgba(0, 0, 0, 0.12);
        }


        .feature-icon {
            width: 65px;
            height: 65px;

            margin: 0 auto 20px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background: #eaf3ff;

            color: #007bff;

            font-size: 28px;
        }


        .feature-card h3 {
            margin: 0 0 12px;

            color: #222;

            font-size: 20px;
        }


        .feature-card p {
            margin: 0;

            color: #666;

            line-height: 1.7;

            font-size: 14px;
        }


        /* =========================================
           MISSION / VISION
        ========================================= */

        .mission-section {
            background: #ffffff;
        }


        .mission-grid {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 30px;
        }


        .mission-card {
            padding: 35px;

            border-radius: 14px;

            background: #f5f7fb;

            border-left: 5px solid #007bff;
        }


        .mission-card h3 {
            margin: 0 0 15px;

            font-size: 25px;

            color: #222;
        }


        .mission-card p {
            margin: 0;

            color: #666;

            line-height: 1.8;
        }


        /* =========================================
           CTA
        ========================================= */

        .about-cta {
            padding: 70px 20px;

            text-align: center;

            background:
                linear-gradient(
                    135deg,
                    #007bff,
                    #0056b3
                );

            color: #ffffff;
        }


        .about-cta h2 {
            margin: 0 0 15px;

            font-size: 34px;
        }


        .about-cta p {
            max-width: 650px;

            margin: 0 auto 28px;

            line-height: 1.7;

            opacity: 0.95;
        }


        .about-cta-button {
            display: inline-block;

            padding: 13px 28px;

            border-radius: 8px;

            background: #ffffff;

            color: #007bff;

            text-decoration: none;

            font-weight: 600;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }


        .about-cta-button:hover {
            transform: translateY(-2px);

            box-shadow:
                0 8px 20px rgba(0, 0, 0, 0.15);
        }


        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 850px) {

            .about-intro {
                grid-template-columns: 1fr;
            }


            .about-intro-image {
                order: 1;
            }


            .about-intro-content {
                order: 2;
            }


            .feature-grid {
                grid-template-columns: 1fr 1fr;
            }


            .mission-grid {
                grid-template-columns: 1fr;
            }


            .about-hero h1 {
                font-size: 42px;
            }

        }


        @media (max-width: 550px) {

            .about-section {
                padding: 50px 15px;
            }


            .about-hero {
                min-height: 350px;
            }


            .about-hero h1 {
                font-size: 34px;
            }


            .about-hero p {
                font-size: 16px;
            }


            .about-intro-image img {
                height: 280px;
            }


            .about-intro-content h2 {
                font-size: 28px;
            }


            .feature-grid {
                grid-template-columns: 1fr;
            }


            .section-heading h2 {
                font-size: 28px;
            }


            .about-cta h2 {
                font-size: 28px;
            }

        }

    </style>

</head>


<body>


<!-- =========================================
     NAVBAR
========================================= -->

<?php require_once __DIR__ . '/includes/navigation.php'; ?>


<main class="about-page">


    <!-- =========================================
         HERO
    ========================================== -->

    <section class="about-hero">

        <div class="about-hero-content">

            <h1>
                About EventSphere
            </h1>

            <p>
                Your complete platform for discovering,
                planning, booking, and managing memorable
                events in one place.
            </p>

        </div>

    </section>


    <!-- =========================================
         INTRODUCTION
    ========================================== -->

    <section class="about-section">

        <div class="about-container">

            <div class="about-intro">


                <div class="about-intro-image">

                    <img
                        src="assets/images/hero.png"
                        alt="EventSphere Events"
                        onerror="this.src='assets/images/hero.png';"
                    >

                </div>


                <div class="about-intro-content">

                    <h2>
                        Welcome to
                        <span>EventSphere</span>
                    </h2>

                    <p>
                        EventSphere is an event management and
                        booking platform designed to make event
                        discovery and booking simple, convenient,
                        and efficient.
                    </p>

                    <p>
                        Whether you are looking for a music night,
                        technology conference, wedding event,
                        cultural program, food festival, or other
                        special occasions, EventSphere helps you
                        find the right venue and submit your booking request
                        with ease.
                    </p>

                    <p>
                        Our platform brings event information,
                        venues, food options, bookings, and payment
                        services together in one easy-to-use system.
                    </p>

                </div>


            </div>

        </div>

    </section>


    <!-- =========================================
         FEATURES
    ========================================== -->

    <section class="about-section">

        <div class="about-container">


            <div class="section-heading">

                <h2>
                    What We Offer
                </h2>

                <p>
                    EventSphere provides everything you need
                    to discover and manage your event experience.
                </p>

            </div>


            <div class="feature-grid">


                <!-- CARD 1 -->

                <div class="feature-card">

                    <div class="feature-icon">
                        🎫
                    </div>

                    <h3>
                        Easy Event Booking
                    </h3>

                    <p>
                        Discover upcoming events and book your
                        preferred venue quickly and easily.
                    </p>

                </div>


                <!-- CARD 2 -->

                <div class="feature-card">

                    <div class="feature-icon">
                        📍
                    </div>

                    <h3>
                        Discover Venues
                    </h3>

                    <p>
                        Find suitable event venues and get useful
                        information before making your booking.
                    </p>

                </div>


                <!-- CARD 3 -->

                <div class="feature-card">

                    <div class="feature-icon">
                        🍽️
                    </div>

                    <h3>
                        Food Menu
                    </h3>

                    <p>
                        Explore available food options and
                        customize your event food preferences.
                    </p>

                </div>


                <!-- CARD 4 -->

                <div class="feature-card">

                    <div class="feature-icon">
                        💳
                    </div>

                    <h3>
                        Simple Payments
                    </h3>

                    <p>
                        Enjoy a convenient booking process with
                        available payment options.
                    </p>

                </div>


                <!-- CARD 5 -->

                <div class="feature-card">

                    <div class="feature-icon">
                        📱
                    </div>

                    <h3>
                        Responsive Design
                    </h3>

                    <p>
                        Access EventSphere comfortably from
                        desktops, tablets, and mobile devices.
                    </p>

                </div>


                <!-- CARD 6 -->

                <div class="feature-card">

                    <div class="feature-icon">
                        🔒
                    </div>

                    <h3>
                        Secure Platform
                    </h3>

                    <p>
                        User accounts, bookings, and forms are
                        protected using secure application practices.
                    </p>

                </div>


            </div>

        </div>

    </section>


    <!-- =========================================
         MISSION & VISION
    ========================================== -->

    <section class="about-section mission-section">

        <div class="about-container">


            <div class="section-heading">

                <h2>
                    Our Mission & Vision
                </h2>

                <p>
                    We want to make event management easier
                    for everyone.
                </p>

            </div>


            <div class="mission-grid">


                <div class="mission-card">

                    <h3>
                        🎯 Our Mission
                    </h3>

                    <p>
                        Our mission is to simplify the event
                        discovery and booking experience by
                        providing users with a reliable,
                        convenient, and user-friendly platform.
                    </p>

                </div>


                <div class="mission-card">

                    <h3>
                        🚀 Our Vision
                    </h3>

                    <p>
                        Our vision is to build a modern event
                        ecosystem where people can easily
                        discover events, choose venues, manage
                        bookings, and enjoy memorable experiences.
                    </p>

                </div>


            </div>

        </div>

    </section>


    <!-- =========================================
         CALL TO ACTION
    ========================================== -->

    <section class="about-cta">

        <h2>
            Ready to Discover Your Next Event?
        </h2>

        <p>
            Explore upcoming events on EventSphere and
            find an experience that matches your interests.
        </p>

        <a
            href="events.php"
            class="about-cta-button"
        >
            Explore Events
        </a>

    </section>


</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
