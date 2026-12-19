<?php
require __DIR__ . '/lib/spam_guard.php';
guard_session();
$question = captcha_new();
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$v = fn($k) => htmlspecialchars($old[$k] ?? '', ENT_QUOTES, 'UTF-8');
$notices = [
    'sent'    => ['success', 'Thank you! Your message has been sent. Our team will contact you soon.'],
    'captcha' => ['danger', 'The answer to the security question was wrong, or the form was sent too fast. Please try again.'],
    'invalid' => ['danger', 'Please fill in your name, a valid email, a subject and a message of at least 10 characters.'],
    'limit'   => ['warning', 'Too many messages from your connection. Please wait an hour, or call or email us directly.'],
    'error'   => ['danger', 'Sorry, your message could not be sent because of a server problem. Please call or email us directly.'],
];
$notice = $notices[$_GET['status'] ?? ''] ?? null;
$title = 'Contact — PT Shiro Xpress International';
$description = 'Hubungi PT Shiro Xpress International untuk penawaran harga kirim internasional. Phone, email and contact form.';
$active = 'contact';
require __DIR__ . '/partials/header.php';
?>
  

    <div class="site-blocks-cover inner-page-cover overlay" style="background-image: url(images/hero_bg_1.jpg);" data-aos="fade">
      <div class="container">
        <div class="row align-items-center justify-content-center text-center">

          <div class="col-md-8" data-aos="fade-up" data-aos-delay="400">
            <h1 class="text-white font-weight-light text-uppercase font-weight-bold">Contact Us</h1>
            <p class="breadcrumb-custom"><a href="index">Home</a> <span class="mx-2">&gt;</span> <span>Contact</span></p>
          </div>
        </div>
      </div>
    </div>  

    
    <div class="site-section bg-light">
      <div class="container">
        <div class="row">
          <div class="col-md-7 mb-5">

            

            <form id="form" action="send-message" method="post" class="p-4 p-md-5 bg-white contact-form">
              <h2 class="h4 text-black mb-4">Send us a message</h2>
              <?php if ($notice): ?>
              <div class="alert alert-<?= $notice[0] ?>" role="alert"><?= $notice[1] ?></div>
              <?php endif; ?>

              <div class="row form-group">
                <div class="col-md-6 mb-3 mb-md-0">
                  <label class="text-black" for="name">Name *</label>
                  <input type="text" id="name" name="name" class="form-control" maxlength="100" required value="<?= $v('name') ?>">
                </div>
                <div class="col-md-6">
                  <label class="text-black" for="tel">Phone / WhatsApp</label>
                  <input type="tel" id="tel" name="tel" class="form-control" maxlength="30" value="<?= $v('tel') ?>">
                </div>
              </div>
              <div class="form-group">
                <label class="text-black" for="email">Email *</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="150" required value="<?= $v('email') ?>">
              </div>
              <div class="form-group">
                <label class="text-black" for="subject">Subject *</label>
                <input type="text" id="subject" name="subject" class="form-control" maxlength="150" required value="<?= $v('subject') ?>" placeholder="e.g. Quote: 50 kg Jakarta to Tokyo by air">
              </div>
              <div class="form-group">
                <label class="text-black" for="message">Message *</label>
                <textarea id="message" name="message" rows="6" class="form-control" minlength="10" maxlength="5000" required placeholder="What do you ship, its weight and size, from where and to where?"><?= $v('message') ?></textarea>
              </div>
              <!-- Honeypot: hidden from people, bots fill it in -->
              <div class="hp-field" aria-hidden="true">
                <label for="website">Leave this empty</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
              </div>
              <div class="form-group">
                <label class="text-black" for="captcha">Security question: what is <?= $question ?>? *</label>
                <input type="text" id="captcha" name="captcha" class="form-control captcha-input" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" required autocomplete="off">
              </div>
              <button type="submit" class="btn btn-primary py-2 px-4 text-white">Send Message</button>
              <p class="small text-muted mt-3 mb-0">By sending this form you agree to our <a href="privacy">privacy policy</a>.</p>
            </form>
          </div>
          <div class="col-md-5">
            
            <div class="p-4 mb-3 bg-white">
              <p class="mb-0 font-weight-bold">Address</p>
              <p class="mb-4">50, Mayjend Sutoyo, Central Java - Indonesia 50514</p>

              <p class="mb-0 font-weight-bold">Phone</p>
              <p class="mb-4"><a href="tel:+6285159670113">+62 851 5967 0113</a></p>

              <p class="mb-0 font-weight-bold">Email Address</p>
              <p class="mb-0"><a href="mailto:cs@jasakiriminternasional.id">cs@jasakiriminternasional.id</a></p>

            </div>
            
            <div class="p-4 mb-3 bg-white">
              <h3 class="h5 text-black mb-3">More Info</h3>
              <p>As a dedicated shipping and forwarding company, we provide round-the-clock service, ensuring seamless support and reliability for our valued customers.</p>
            </div>

          </div>
        </div>
      </div>
    </div>

<?php require __DIR__ . '/partials/footer.php'; ?>
