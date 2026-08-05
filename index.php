<?php
// home.php (or index.php)
// NOTE: This page is public (no session required).
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Plastic Recycling Rewards</title>

  <style>
    :root{
      --green:#26a65b;
      --green2:#1f8f4d;
      --dark:#0f172a;
      --text:#1f2937;
      --muted:#6b7280;
      --card:#ffffff;
      --shadow:0 18px 45px rgba(0,0,0,.12);
      --shadow2:0 10px 25px rgba(0,0,0,.10);
      --border:1px solid rgba(0,0,0,.08);
    }

    *{ box-sizing:border-box; }
    html, body { height: 100%; }
    body{
      margin:0;
      font-family: Arial, sans-serif;
      color: var(--text);
      background:#0b1220;
      overflow-x:hidden;
    }

    /* ===== Dynamic background slideshow ===== */
    .hero-bg{
      position: relative;
      min-height: 92vh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding: 90px 0 60px;
      isolation:isolate;
    }
    .bg-slide{
      position:absolute;
      inset:0;
      background-position:center;
      background-size:cover;
      opacity:0;
      transition: opacity 1.2s ease;
      transform: scale(1.03);
      filter: saturate(1.1) contrast(1.05);
      z-index:-3;
    }
    .bg-slide.active{ opacity:1; }

    .bg-overlay{
      position:absolute;
      inset:0;
      background:
        radial-gradient(900px 500px at 20% 10%, rgba(38,166,91,.35), transparent 60%),
        radial-gradient(900px 500px at 80% 0%, rgba(34,197,94,.25), transparent 55%),
        linear-gradient(180deg, rgba(2,6,23,.65), rgba(2,6,23,.85));
      z-index:-2;
    }

    /* ===== Top nav ===== */
    .nav{
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 9999;
      backdrop-filter: blur(10px);
      background: rgba(2,6,23,.55);
      border-bottom: 1px solid rgba(255,255,255,.08);
    }
    .nav-inner{
      width: min(1100px, 92%);
      margin: 0 auto;
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding: 14px 0;
      gap: 16px;
    }
    .brand{
      display:flex;
      align-items:center;
      gap:10px;
      color:#fff;
      text-decoration:none;
      font-weight:900;
      letter-spacing:.2px;
    }
    .brand-badge{
      width: 40px;
      height: 40px;
      border-radius: 12px;
      background: linear-gradient(180deg, rgba(38,166,91,1), rgba(31,143,77,1));
      box-shadow: 0 16px 35px rgba(38,166,91,.25);
      display:grid;
      place-items:center;
      color:#fff;
      font-weight:900;
    }
    .nav-links{
      display:flex;
      align-items:center;
      gap: 14px;
      flex-wrap:wrap;
      justify-content:flex-end;
    }
    .nav-links a{
      color: rgba(255,255,255,.85);
      text-decoration:none;
      font-weight:700;
      font-size: 14px;
      padding: 8px 10px;
      border-radius: 10px;
      transition: all .18s ease;
    }
    .nav-links a:hover{
      color:#fff;
      background: rgba(255,255,255,.08);
    }

    /* Buttons */
    .btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap: 8px;
      border: none;
      border-radius: 12px;
      padding: 10px 14px;
      font-weight: 900;
      cursor: pointer;
      text-decoration:none;
      transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease;
      box-shadow: 0 10px 25px rgba(0,0,0,.18);
      white-space:nowrap;
    }
    .btn:hover{ transform: translateY(-1px); box-shadow: 0 14px 30px rgba(0,0,0,.22); }
    .btn-green{
      color:#fff;
      background: linear-gradient(180deg, var(--green), var(--green2));
    }
    .btn-ghost{
      color:#fff;
      background: rgba(255,255,255,.10);
      border: 1px solid rgba(255,255,255,.16);
      box-shadow:none;
    }
    .btn-ghost:hover{ background: rgba(255,255,255,.14); }

    /* ===== Hero content ===== */
    .hero-inner{
      width: min(1100px, 92%);
      display:grid;
      grid-template-columns: 1.25fr .75fr;
      gap: 22px;
      align-items:start;
    }

    .headline{
      color:#fff;
      font-size: clamp(28px, 3.2vw, 46px);
      line-height: 1.05;
      margin: 0 0 12px;
      letter-spacing: .2px;
      text-shadow: 0 10px 30px rgba(0,0,0,.35);
    }
    .subhead{
      color: rgba(255,255,255,.86);
      font-size: 16px;
      line-height: 1.55;
      margin: 0 0 18px;
      max-width: 62ch;
    }

    .hero-actions{
      display:flex;
      gap: 12px;
      flex-wrap: wrap;
      margin-top: 6px;
    }

    .goals-card{
      background: rgba(255,255,255,.92);
      border: 1px solid rgba(255,255,255,.25);
      border-radius: 16px;
      padding: 16px;
      box-shadow: var(--shadow);
    }
    .goals-title{
      margin: 0 0 10px;
      color: var(--green2);
      font-weight: 900;
      letter-spacing: .2px;
      font-size: 18px;
    }
    .goal{
      display:flex;
      gap: 12px;
      padding: 12px;
      border-radius: 14px;
      background: #fff;
      border: var(--border);
      box-shadow: var(--shadow2);
      margin-bottom: 10px;
    }
    .goal:last-child{ margin-bottom: 0; }
    .goal-icon{
      width: 38px;
      height: 38px;
      border-radius: 12px;
      display:grid;
      place-items:center;
      color:#fff;
      font-weight: 900;
      background: linear-gradient(180deg, var(--green), var(--green2));
      box-shadow: 0 12px 25px rgba(38,166,91,.25);
      flex: 0 0 auto;
    }
    .goal h4{
      margin: 0;
      font-size: 14px;
      font-weight: 900;
    }
    .goal p{
      margin: 4px 0 0;
      font-size: 13px;
      color: var(--muted);
      line-height: 1.35;
    }

    /* ===== Sections ===== */
    .section{
      width: min(1100px, 92%);
      margin: 0 auto;
      padding: 56px 0;
    }
    .section h2{
      margin: 0 0 12px;
      color: var(--dark);
      font-size: 28px;
    }
    .section p.lead{
      margin: 0 0 24px;
      color: #334155;
      line-height: 1.6;
      max-width: 80ch;
    }

    .grid-3{
      display:grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
    }
    .card{
      background: var(--card);
      border-radius: 16px;
      border: var(--border);
      box-shadow: var(--shadow2);
      padding: 18px;
      transition: transform .16s ease, box-shadow .16s ease;
    }
    .card:hover{
      transform: translateY(-2px);
      box-shadow: var(--shadow);
    }
    .card h3{
      margin: 0 0 8px;
      color: var(--green2);
      font-size: 18px;
    }
    .card p{
      margin: 0;
      color: #475569;
      line-height: 1.55;
      font-size: 14px;
    }

    /* ===== Team ===== */
    .team-grid{
      display:grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
    }
    .member{
      background:#fff;
      border: var(--border);
      border-radius: 16px;
      box-shadow: var(--shadow2);
      overflow:hidden;
      transition: transform .16s ease, box-shadow .16s ease;
    }
    .member:hover{ transform: translateY(-2px); box-shadow: var(--shadow); }
    .member .photo{
      height: 160px;
      width: 100%;
      object-fit: cover;
      background: #e5e7eb;
      display:block;
    }
    .member .info{
      padding: 14px;
    }
    .member .name{
      margin: 0;
      font-weight: 900;
      color: #0f172a;
      font-size: 16px;
    }
    .member .role{
      margin: 6px 0 0;
      color: #64748b;
      font-size: 13px;
      font-weight: 700;
    }

    /* ===== Footer ===== */
    .footer{
      padding: 26px 0 40px;
      background: linear-gradient(180deg, #ffffff, #f8fafc);
      border-top: 1px solid rgba(0,0,0,.06);
    }
    .footer .inner{
      width: min(1100px, 92%);
      margin: 0 auto;
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap: 14px;
      flex-wrap:wrap;
      color:#475569;
      font-size: 14px;
    }
    .pill{
      padding: 8px 12px;
      border-radius: 999px;
      background: #fff;
      border: var(--border);
      box-shadow: 0 10px 20px rgba(0,0,0,.06);
      color:#0f172a;
      font-weight: 800;
    }

    /* Responsive */
    @media (max-width: 980px){
      .hero-inner{ grid-template-columns: 1fr; }
      .goals-card{ max-width: 640px; }
      .grid-3{ grid-template-columns: 1fr; }
      .team-grid{ grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 520px){
      .team-grid{ grid-template-columns: 1fr; }
      .brand-badge{ width: 36px; height: 36px; }
    }
  </style>
</head>

<body>

  <!-- Top Nav -->
  <div class="nav">
    <div class="nav-inner">
      <a class="brand" href="#">
        <span class="brand-badge">♻</span>
        Plastic Rewards
      </a>

      <div class="nav-links">
        <a href="#about">About</a>
        <a href="#mission">Mission</a>
        <a href="#team">Team</a>

        <!-- Buttons -->
        <a class="btn btn-ghost" href="login.php">Login</a>
        <a class="btn btn-green" href="register.php">Register</a>
      </div>
    </div>
  </div>

  <!-- Hero with background slideshow -->
  <section class="hero-bg" id="top">

    <!-- ✅ Add/Change background images here (paths) -->
    <!-- Example: assets/hero/bg1.jpg, assets/hero/bg2.jpg, assets/hero/bg3.jpg -->
    <div class="bg-slide active" style="background-image:url('uploads/admin_uploads/login_bg.jpeg');"></div>
    <div class="bg-slide" style="background-image:url('uploads/admin_uploads/login_bg.');"></div>
    <div class="bg-slide" style="background-image:url('uploads/admin_uploads/login_bg.');"></div>
    <!-- ✅ END background images -->

    <div class="bg-overlay"></div>

    <div class="hero-inner">
      <div>
        <h1 class="headline">Turn Plastic Waste into Rewards.</h1>
        <p class="subhead">
          Submit plastic, earn points, and redeem eco-friendly products from approved local shops.
          Together we reduce pollution and build cleaner communities.
        </p>

        <div class="hero-actions">
          <a class="btn btn-green" href="register.php">Get Started</a>
          <a class="btn btn-ghost" href="#about">Learn More</a>
        </div>
      </div>

      <div class="goals-card">
        <div class="goals-title">Our Goals</div>

        <div class="goal">
          <div class="goal-icon">1</div>
          <div>
            <h4>Reduce Plastic Pollution</h4>
            <p>Encourage recycling and proper disposal through rewards.</p>
          </div>
        </div>

        <div class="goal">
          <div class="goal-icon">2</div>
          <div>
            <h4>Support Local Shops</h4>
            <p>Connect customers with approved shops offering sustainable products.</p>
          </div>
        </div>

        <div class="goal">
          <div class="goal-icon">3</div>
          <div>
            <h4>Build Better Habits</h4>
            <p>Make eco-friendly actions simple, visible, and motivating.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- About -->
  <section class="section" id="about">
    <h2>About Us</h2>
    <p class="lead">
      We’re a community-driven platform that rewards people for responsible plastic collection.
      Your contributions earn points that can be redeemed for products, while helping reduce waste.
    </p>

    <div class="grid-3">
      <div class="card">
        <h3>Simple</h3>
        <p>Upload plastic submissions, get verified, earn points — all in a clean dashboard.</p>
      </div>
      <div class="card">
        <h3>Transparent</h3>
        <p>Track your submissions, purchases, wishlist, and points anytime.</p>
      </div>
      <div class="card">
        <h3>Impactful</h3>
        <p>Every submission helps reduce pollution and supports local eco-friendly businesses.</p>
      </div>
    </div>
  </section>

  <!-- Mission -->
  <section class="section" id="mission">
    <h2>Our Mission</h2>
    <p class="lead">
      Make recycling rewarding and accessible. We aim to create a system where responsible choices
      feel good, look good, and benefit everyone — people, shops, and the planet.
    </p>

    <div class="grid-3">
      <div class="card">
        <h3>Educate</h3>
        <p>Promote awareness about plastic waste and smart disposal habits.</p>
      </div>
      <div class="card">
        <h3>Incentivize</h3>
        <p>Motivate consistent recycling through points and meaningful rewards.</p>
      </div>
      <div class="card">
        <h3>Collaborate</h3>
        <p>Work with local shops to grow a practical, sustainable ecosystem.</p>
      </div>
    </div>
  </section>

  <!-- Team -->
  <section class="section" id="team">
    <h2>Our Team</h2>
    <p class="lead">
      A small team with a big goal: build clean tech that helps communities stay clean.
    </p>

    <div class="team-grid">
      <!-- ✅ Add/Change team member photos here (paths) -->
      <!-- Example: assets/team/member1.jpg -->
      <div class="member">
        <img class="photo" src="assets/team/member1.jpg" alt="Team member photo">
        <div class="info">
          <p class="name">Member Name 1</p>
          <p class="role">Project Lead</p>
        </div>
      </div>

      <div class="member">
        <img class="photo" src="assets/team/member2.jpg" alt="Team member photo">
        <div class="info">
          <p class="name">Member Name 2</p>
          <p class="role">Backend Developer</p>
        </div>
      </div>

      <div class="member">
        <img class="photo" src="assets/team/member3.jpg" alt="Team member photo">
        <div class="info">
          <p class="name">Member Name 3</p>
          <p class="role">Frontend Developer</p>
        </div>
      </div>

      <div class="member">
        <img class="photo" src="assets/team/member4.jpg" alt="Team member photo">
        <div class="info">
          <p class="name">Member Name 4</p>
          <p class="role">UI / QA</p>
        </div>
      </div>
      <!-- ✅ END team images -->
    </div>
  </section>

  <footer class="footer">
    <div class="inner">
      <div>© <?php echo date("Y"); ?> Plastic Rewards • All rights reserved</div>
      <div class="pill">Made for a cleaner tomorrow ♻</div>
    </div>
  </footer>

  <script>
    // Background slideshow logic (dynamic background images)
    const slides = document.querySelectorAll('.bg-slide');
    let idx = 0;

    setInterval(() => {
      slides[idx].classList.remove('active');
      idx = (idx + 1) % slides.length;
      slides[idx].classList.add('active');
    }, 4500); // change every 4.5 seconds
  </script>

</body>
</html>
