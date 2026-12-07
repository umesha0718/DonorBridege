<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DonorBridge | Blood donation coordination</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/home-navigation.css">
</head>
<body>
<header class="header">
    <a class="brand" href="index.php"><span class="mark" aria-hidden="true">+</span> DonorBridge</a>
    <nav aria-label="Main navigation"><a href="#donors">For donors</a><a href="#hospital-staff">For hospital staff</a><a href="#how-it-works">How it works</a></nav>
</header>
<main>
<section class="welcome" aria-labelledby="welcome-heading">
    <p class="eyebrow">CONNECTING DONORS & HOSPITALS</p>
    <h1 id="welcome-heading">A little coordination.<br>A meaningful difference.</h1>
    <p class="intro">Choose your workspace to get started. Donors manage their availability; hospital staff coordinate blood requests and stock.</p>
</section>
<div class="portals">
    <section class="portal donor-portal" id="donors" aria-labelledby="donor-heading">
        <span class="portal-label">DONOR WORKSPACE</span>
        <h2 id="donor-heading">I want to donate blood</h2>
        <p>Keep your profile up to date and receive alerts for matching hospital requests.</p>
        <ul><li>Choose when you are available</li><li>Manage your privacy and consent</li><li>View your donation alerts</li></ul>
        <div class="portal-actions"><a class="button" href="login.php">Donor login</a><a class="secondary-button" href="register.php">Create donor account</a></div>
        <p class="portal-note">For individuals who want to volunteer as blood donors.</p>
    </section>
    <section class="portal staff-portal" id="hospital-staff" aria-labelledby="staff-heading">
        <span class="portal-label">HOSPITAL WORKSPACE</span>
        <h2 id="staff-heading">I work at a hospital</h2>
        <p>Coordinate verified requests and maintain your hospital's reported blood stock.</p>
        <ul><li>Find potential donors and send in-app alerts</li><li>Create, verify and close requests</li><li>Update stock and review its history</li></ul>
        <div class="portal-actions"><a class="button" href="staff-login.php">Staff login</a><a class="secondary-button" href="staff-register.php">Create staff account</a></div>
        <p class="portal-note">New staff accounts need administrator approval and a hospital assignment.</p>
    </section>
</div>
<section class="how-it-works" id="how-it-works" aria-labelledby="how-heading">
    <p class="eyebrow">HOW IT WORKS</p><h2 id="how-heading">Clear steps. Thoughtful coordination.</h2>
    <div class="cards">
        <article><span class="category">01 · DONOR CHOICE</span><h3>Availability and consent</h3><p>Donors choose whether they can be found and receive matching donation alerts.</p></article>
        <article><span class="category">02 · HOSPITAL REQUEST</span><h3>Verified requirements</h3><p>Hospital staff verify requests before inviting potential matching donors.</p></article>
        <article><span class="category">03 · CURRENT RECORDS</span><h3>Stock with a history</h3><p>Staff record available units, update reasons and timestamps for their hospital.</p></article>
    </div>
</section>
<aside class="privacy-note"><strong>People first. Privacy always.</strong><p>Personal donor contact details are not displayed in search results. Matching identifies potential volunteers; medical screening stays with the hospital.</p></aside>
</main>
<footer><strong>DonorBridge</strong><span>Connecting willing donors and hospitals.</span><a href="admin-login.php">Administrator login</a></footer>
</body></html>