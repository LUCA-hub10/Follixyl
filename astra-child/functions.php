<?php
// -------------------- Sessions Front-end --------------------
add_action('init', function(){
    if(!session_id()) session_start();
});

// -------------------- WP Mail From --------------------
add_filter('wp_mail_from', function($email){
    return 'no-reply@follixyl.com';
});
add_filter('wp_mail_from_name', function($name){
    return 'Doctor Space';
});

// -------------------- Styles --------------------
add_action('wp_enqueue_scripts', function() {

    // CSS du thème parent avec version dynamique
    wp_enqueue_style(
        'astra-parent-style',
        get_template_directory_uri() . '/style.css',
        array(),
        filemtime(get_template_directory() . '/style.css') // version automatique
    );

    // CSS du thème enfant avec version dynamique
    wp_enqueue_style(
        'astra-child-style',
        get_stylesheet_uri(),
        array('astra-parent-style'),
        filemtime(get_stylesheet_directory() . '/style.css') // version automatique
    );

    // CSS pour les shortcodes spécifiques avec version dynamique
    $shortcodes = [
        'doctor_space_form' => 'doctor-space.css',
        'doctor_dashboard' => 'doctor-dashboard.css',
        'doctor_reset_password' => 'doctor-dashboard.css',
        'doctor_forgot_password' => 'doctor-forgot-password.css'
    ];

    foreach($shortcodes as $sc => $file){
        if(is_singular() && has_shortcode(get_post()->post_content ?? '', $sc)){
            wp_enqueue_style(
                $sc.'-style',
                get_stylesheet_directory_uri() . '/' . $file,
                array('astra-child-style'),
                filemtime(get_stylesheet_directory() . '/' . $file) // version automatique
            );
        }
    }
    
        /* ===== Charger le CSS du quiz Follixyl si le shortcode existe =====
    if(is_singular() && has_shortcode(get_post()->post_content ?? '', 'qsm quiz=1')) {
        wp_enqueue_style('follixyl-quiz-style', get_stylesheet_directory_uri() . '/follixyl-quiz.css', array('astra-child-style'));
    }
    */

   
}); 
// -------------------- Shortcode Login/Register --------------------
add_shortcode('doctor_space_form', function(){
    ob_start(); ?>
<section class="doctor-space-section">
  <div class="form-box">
	<form id="doctor-form" method="post">
      <h2 id="form-title">Login</h2>
      <div class="inputbox">
        <ion-icon name="mail-outline"></ion-icon>
        <input type="email" name="email" required>
        <label>Email</label>
      </div>
      <div class="inputbox">
        <ion-icon name="lock-closed-outline"></ion-icon>
        <input type="password" name="password" id="password" required>
        <label>Mot de passe</label>
        <span class="toggle-pass" onclick="togglePassword()">👁️</span>
      </div>
      <div class="forget">
        <label><input type="checkbox" name="remember"> Remember Me</label>
        <a href="<?php echo site_url('/forgot-password'); ?>">Forgot password?</a>
      </div>
      <button type="submit">Login <div class="spinner"></div></button>
      <div class="register">
        <p id="switch-text">Don't have an account? <a href="#" id="switch-form">Register</a></p>
      </div>
      <input type="hidden" name="action" value="doctor_login">
      <?php wp_nonce_field('doctor_form_nonce','nonce'); ?>
      <div id="form-message" class="form-message"></div>
    </form>

  </div>
</section>

<script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
<script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>

<script>
const doctorForm = document.getElementById('doctor-form');
const formBtn = doctorForm.querySelector('button');
let isLogin = true;

document.addEventListener('click', e=>{
  if(e.target.id==='switch-form'){
    e.preventDefault();
    isLogin = !isLogin;
    const formTitle = document.getElementById('form-title');
    const switchText = document.getElementById('switch-text');
    if(isLogin){
      formTitle.textContent = 'Login';
      formBtn.childNodes[0].textContent='Login ';
      switchText.innerHTML = `Don't have an account? <a href="#" id="switch-form">Register</a>`;
      doctorForm.querySelector('input[name="action"]').value='doctor_login';
    } else {
      formTitle.textContent = 'Register';
      formBtn.childNodes[0].textContent='Register ';
      switchText.innerHTML = `Already have an account? <a href="#" id="switch-form">Login</a>`;
      doctorForm.querySelector('input[name="action"]').value='doctor_register';
    }
  }
});

function togglePassword(){
  const pass = document.getElementById('password');
  pass.type = (pass.type==='password')?'text':'password';
}

function showMessage(msg,color){
  const fm = document.getElementById('form-message');
  fm.style.color=color;
  fm.textContent=msg;
}

doctorForm.addEventListener('submit', e=>{
  e.preventDefault();
  const spinner = formBtn.querySelector('.spinner');
  spinner.style.display='block';
  formBtn.disabled=true;

  const formData = new FormData(doctorForm);

  fetch('<?php echo admin_url("admin-ajax.php"); ?>',{
    method:'POST',
    credentials:'same-origin',
    body:formData
  }).then(res=>res.json())
  .then(data=>{
    spinner.style.display='none';
    formBtn.disabled=false;
    showMessage(data.data,data.success?'lightgreen':'red');
    if(data.success && isLogin){
      setTimeout(()=>{ window.location.href='/dashboard'; },1000);
    }
  });
});
</script>
<?php return ob_get_clean(); });

// -------------------- AJAX Register/Login --------------------
add_action('wp_ajax_nopriv_doctor_register','doctor_register_callback');
add_action('wp_ajax_doctor_register','doctor_register_callback');
add_action('wp_ajax_nopriv_doctor_login','doctor_login_callback');
add_action('wp_ajax_doctor_login','doctor_login_callback');

function doctor_register_callback(){
    global $wpdb;
    check_ajax_referer('doctor_form_nonce','nonce');
    $email = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if(empty($email) || empty($password)) wp_send_json_error('Email and password required.');
    $table = $wpdb->prefix.'doctor_space_users';
    if($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE email=%s",$email))>0) wp_send_json_error('Email already exists.');
    $hash = password_hash($password,PASSWORD_DEFAULT);
    $wpdb->insert($table,['email'=>$email,'password'=>$hash,'created_at'=>current_time('mysql')]);

    $subject = 'Bienvenue sur Doctor Space';
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    $login_link = site_url('/login');
    $message = "
    <html><body>
    <h2 style='color:#2a9df4;'>Bienvenue sur Doctor Space</h2>
    <p>Thank you for your registration !</p>
    <p>Votre login : <strong>$email</strong></p>
    <p><a href='$login_link' style='padding:10px 20px;background:#2a9df4;color:#fff;text-decoration:none;border-radius:5px;'>Se connecter</a></p>
    <p>If you did not create this account, please ignore this email..</p>
    </body></html>";
    wp_mail($email, $subject, $message, $headers);

    wp_send_json_success('Registration complete. You can now login.');
}

function doctor_login_callback(){
    global $wpdb;
    check_ajax_referer('doctor_form_nonce','nonce');
    $email = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $table = $wpdb->prefix.'doctor_space_users';
    $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE email=%s",$email));
    if(!$user) wp_send_json_error('Email not found.');
    if(!password_verify($password,$user->password)) wp_send_json_error('Incorrect password.');
    $_SESSION['doctor_email'] = $email;
    wp_send_json_success('Login successful!');
}

/// -------------------- Shortcode Dashboard avec Sections --------------------
add_shortcode('doctor_dashboard', function(){
    if(!isset($_SESSION['doctor_email'])){
        return '<p class="dashboard-login-message">Veuillez vous connecter d’abord : <a href="/login">Login</a></p>';
    }
    ob_start(); ?>
<div class="doctor-dashboard-layout">
  
  <!-- Sidebar -->
  <aside class="dashboard-sidebar">
    <div class="sidebar-logo">Doctor Space</div>
    <ul class="sidebar-menu">
      <li><a href="#" data-section="home" class="active"><ion-icon name="home-outline"></ion-icon> Account</a></li>
      <li><a href="#" data-section="profile"><ion-icon name="person-outline"></ion-icon> Profil</a></li>
      <li><a href="#" data-section="settings"><ion-icon name="settings-outline"></ion-icon> Manage</a></li>
      <li><a href="?doctor_logout=1"><ion-icon name="log-out-outline"></ion-icon>Logout</a></li>
    </ul>
  </aside>
  
  <!-- Main Content -->
  <main class="dashboard-content">
    
    <!-- Section Dashboard -->
    <section id="section-home" class="dashboard-section active">
      <h2>Welcome to your dashboard</h2>
      <p> You will find the main information.</p>
    </section>
    
    <!-- Section Profil -->
    <section id="section-profile" class="dashboard-section">
      <h2>Profil</h2>
      <p>Here we will display the profile information.</p>
    </section>
    
    <!-- Section Paramètres -->
    <section id="section-settings" class="dashboard-section">
      <h2>Reset your password</h2>
      <p>To reset your password, enter your email below :</p>
      
      <form id="dashboard-email-form">
          <div class="inputbox">
              <input type="email" name="email" required>
              <label>Email</label>
          </div>
          <button type="submit">Send password reset link</button>
          <div id="dashboard-message"></div>
      </form>
    </section>

    <script>
    document.addEventListener("DOMContentLoaded", function(){
        const form = document.getElementById('dashboard-email-form');
        if(form){
            form.addEventListener('submit', function(e){
                e.preventDefault();
                const formData = new FormData(form);
                formData.append('action','request_password_reset'); // 🔑 utilise ton callback existant

                fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
                    method: "POST",
                    credentials: "same-origin",
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    const msg = document.getElementById('dashboard-message');
                    msg.style.marginTop = "10px";
                    msg.style.fontWeight = "bold";
                    msg.style.color = data.success ? "green" : "red";
                    msg.textContent = data.data;
                })
                .catch(err=>{
                    document.getElementById('dashboard-message').textContent = "Erreur interne, réessayez.";
                });
            });
        }
    });
    </script>
    
  </main>
</div>
<?php
return ob_get_clean();
});

// -------------------- Enqueue CSS et JS --------------------
function enqueue_doctor_dashboard_assets() {
    // CSS
    wp_enqueue_style(
        'doctor-dashboard',
        get_stylesheet_directory_uri() . '/doctor-dashboard.css', // crée ce fichier dans le thème enfant
        [],
        '1.0'
    );

    // Ionicons (pour les icônes)
    wp_enqueue_script(
        'ionicons',
        'https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js',
        [],
        null,
        true
    );

    // JS du dashboard
    wp_enqueue_script(
        'doctor-dashboard-js',
        get_stylesheet_directory_uri() . '/js/doctor-dashboard.js',
        ['jquery'],
        '1.0',
        true
    );
}
add_action('wp_enqueue_scripts', 'enqueue_doctor_dashboard_assets');


// -------------------- Shortcode Forgot Password (Login Page) --------------------
add_shortcode('doctor_forgot_password', function(){
    ob_start(); ?>
<div class="doctor-forgot-password">
    <h2>Forgot your password?</h2>
    <form id="forgot-password-form">
        <div class="inputbox">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <!-- 🔹 Contexte pour distinguer la page login -->
        <input type="hidden" name="context" value="login">
        <button type="submit">Send the reset link</button>
        <div id="forgot-message"></div>
    </form>
</div>
<script>
document.getElementById('forgot-password-form').addEventListener('submit', e=>{
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action','request_password_reset');

    fetch('<?php echo admin_url("admin-ajax.php"); ?>',{
        method:'POST',
        credentials:'same-origin',
        body:formData
    })
    .then(res=>res.json())
    .then(data=>{
        const msg = document.getElementById('forgot-message');
        msg.style.color = data.success ? 'lightgreen' : 'red';
        msg.textContent = data.data;
    });
});
</script>
<?php return ob_get_clean();
});


// -------------------- AJAX Request Password Reset (Deux Logiques) --------------------
add_action('wp_ajax_request_password_reset','request_password_reset_callback');
add_action('wp_ajax_nopriv_request_password_reset','request_password_reset_callback');

function request_password_reset_callback(){
    global $wpdb;
    $email = sanitize_email($_POST['email'] ?? '');
    $context = sanitize_text_field($_POST['context'] ?? ''); // 🔹 Contexte : login ou dashboard
    $table = $wpdb->prefix.'doctor_space_users';

    // Vérifier si l'email existe
    $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE email=%s",$email));

    if($context === 'login'){
        // 🔹 Logique Login : email uniquement si existant
        if(!$exists){
            wp_send_json_error('This email is not registered.');
        }
    }

    // Générer un token et une date d'expiration
    $token = bin2hex(random_bytes(16));
    $expire = date('Y-m-d H:i:s', strtotime('+1 hour'));

    if($exists){
        // 🔹 Si l'email existe : mise à jour du token
        $wpdb->update($table, [
            'reset_token'=>$token,
            'reset_token_expire'=>$expire
        ], ['email'=>$email]);
    } elseif($context !== 'login'){
        // 🔹 Si dashboard (Doctor Space) : créer un enregistrement fictif pour universel
        $wpdb->insert($table, [
            'email'=>$email,
            'password'=>'',
            'reset_token'=>$token,
            'reset_token_expire'=>$expire,
            'created_at'=>current_time('mysql')
        ]);
    }

    // Envoyer l'email de réinitialisation
    $reset_link = add_query_arg(['reset_token'=>$token,'email'=>$email], site_url('/change-password'));
    $subject = 'Reset your password';
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    $message = "
    <html>
    <body style='font-family:Arial,sans-serif; color:#333;'>
      <h2 style='color:#064b74;'>Password reset</h2>
      <p>To change your password, click the button below :</p>
      <p><a href='$reset_link' style='padding:10px 20px;background:#064b74;color:#fcbf49;text-decoration:none;border-radius:5px;'>Reset my password</a></p>
      <p>This link is valid for 1 hour.</p>
      <p>If you did not request this change, please ignore this email.</p>
    </body>
    </html>
    ";
    wp_mail($email, $subject, $message, $headers);

    wp_send_json_success('Email sent! Check your inbox.');
}


// -------------------- Shortcode Reset Password --------------------
add_shortcode('doctor_reset_password', function(){
    if(!isset($_GET['reset_token'], $_GET['email'])) return 'Lien invalide.';

    global $wpdb;
    $email = sanitize_email($_GET['email']);
    $token = sanitize_text_field($_GET['reset_token']);
    $table = $wpdb->prefix.'doctor_space_users';

    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE email=%s AND reset_token=%s AND reset_token_expire >= NOW()",
        $email, $token
    ));
    if(!$user) return 'Invalid or expired link.';

    ob_start(); ?>
<div class="doctor-reset-password">
    <h3>Reset your password</h3>
    <form id="reset-password-form">
        <div class="inputbox"><label>New password</label><input type="password" name="new_password" required></div>
        <div class="inputbox"><label>Confirm password</label><input type="password" name="confirm_password" required></div>
        <input type="hidden" name="email" value="<?php echo esc_attr($email); ?>">
        <input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
        <button type="submit">Change password</button>
        <div id="reset-message"></div>
    </form>
</div>
<script>
document.getElementById('reset-password-form').addEventListener('submit', e=>{
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action','reset_password');

    fetch('<?php echo admin_url("admin-ajax.php"); ?>',{
        method:'POST',
        credentials:'same-origin',
        body:formData
    }).then(res=>res.json())
    .then(data=>{
        const msg = document.getElementById('reset-message');
        msg.style.color = data.success ? 'lightgreen' : 'red';
        msg.textContent = data.data;
        if(data.success){
            setTimeout(()=>{ window.location.href = "<?php echo site_url('/doctors-space'); ?>"; }, 3000);
        }
    });
});
</script>
<?php return ob_get_clean();
});

// -------------------- AJAX Reset Password --------------------
add_action('wp_ajax_nopriv_reset_password','reset_password_callback');
function reset_password_callback(){
    global $wpdb;
    $email = sanitize_email($_POST['email'] ?? '');
    $token = sanitize_text_field($_POST['token'] ?? '');
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $table = $wpdb->prefix.'doctor_space_users';

    if(empty($email) || empty($token) || empty($new) || empty($confirm))
        wp_send_json_error('Tous les champs sont obligatoires.');

    if($new !== $confirm)
        wp_send_json_error('Les mots de passe ne correspondent pas.');

    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table WHERE email=%s AND reset_token=%s AND reset_token_expire >= NOW()",
        $email, $token
    ));

    if(!$user) wp_send_json_error('Lien invalide ou expiré.');

    $hash = password_hash($new,PASSWORD_DEFAULT);
    $wpdb->update($table, [
        'password'=>$hash,
        'reset_token'=>null,
        'reset_token_expire'=>null
    ], ['email'=>$email]);

    wp_send_json_success('Password changed successfully! You will be redirected to the login page.');
}

// -------------------- Logout --------------------
add_shortcode('doctor_logout', function(){
    if(!isset($_SESSION['doctor_email'])) return '';
    return '<form method="post"><button type="submit" name="doctor_logout_btn">Logout</button></form>';
});

add_action('init', function(){
    if(isset($_POST['doctor_logout_btn']) || (isset($_GET['doctor_logout']) && $_GET['doctor_logout']=='1')){
        unset($_SESSION['doctor_email']);
        session_destroy();
        wp_safe_redirect(home_url());
        exit;
    }
});

// Charger bannière globale
require_once get_stylesheet_directory() . '/banner.php';

// Charger CSS bannière
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style('custom-banner', get_stylesheet_directory_uri() . '/banner.css');
});

// -------------------- Rendre le H3 cliquable vers un PDF --------------------
add_filter('the_content', function($content){
    // URL publique du PDF (espaces encodés en %20)
    $pdf_url = 'https://follixyl.com/wp-content/uploads/2025/09/Capixyl%20ETUDE%20CLINIQUE.pdf';

    // Classe exacte du H3
    $search = '<h3 class="wp-block-heading has-ast-global-color-3-color has-text-color has-link-color wp-elements-5ba5cbe7d9cacfcd8cf12b74d1f4ef50">';
    $replace = $search . '<a href="'.$pdf_url.'" target="_blank" style="color:inherit;text-decoration:none;">';

    // Fermer le <a> avant </h3>
    $content = str_replace($search, $replace, $content);
    $content = str_replace('</h3>', '</a></h3>', $content);

    return $content;
});

add_filter('the_content', function($content){
    // URL publique du PDF
    $pdf_url = 'https://follixyl.com/wp-content/uploads/2025/09/A%20prospective%20study%20in%20the%20treatment%20of%20androgenic%20alopecia%20using%20combination%20of%20procapil%20capixyl%20rede.pdf';


  // Classe exacte du H3
    $search = '<h3 class="wp-block-heading has-ast-global-color-3-color has-text-color has-link-color wp-elements-652d959814417115db38fa630549efc7">';
    $replace = $search . '<a href="'.$pdf_url.'" target="_blank" style="color:inherit;text-decoration:none;">';


    // Fermer le <a> avant </h3>
    $content = str_replace($search, $replace, $content);
    $content = str_replace('</h3>', '</a></h3>', $content);

    return $content;

});




add_action('astra_content_after', function() {
    // Afficher seulement sur la vraie page d'accueil, pas sur la page du blog
    if (is_front_page() && !is_home()) {
        echo '
        <div class="home-gif">
            <img src="' . get_stylesheet_directory_uri() . '/images/websitegiffollixyl.gif" alt="Animation GIF">
        </div>
        ';
    }
});

// === Bouton "descendre en bas" en haut à gauche === //
function scroll_bottom_button_fixed() {
    ?>
    <style>
    /* === Desktop (≥ 1025px) === */
    @media screen and (min-width: 1025px) {
      #scrollBottomBtn {
        position: fixed;
        top: 67px;
        left: 20px;
        z-index: 9999;
        background-color: #064b74;
        color: #fff;
        border: none;
        padding: 14px 14px;
        font-size: 18px;
        cursor: pointer;
        border-radius: 8px;
        transition: opacity 0.3s ease, background-color 0.3s ease;
      }
    }

    /* === Tablette (entre 769px et 1024px) === */
    @media screen and (min-width: 769px) and (max-width: 1024px) {
      #scrollBottomBtn {
        position: fixed;
        top: 55px; 
        left: 15px;
        z-index: 9999;
        background-color: #064b74;
        color: #fff;
        border: none;
        padding: 12px 12px;
        font-size: 16px;
        cursor: pointer;
        border-radius: 8px;
        transition: opacity 0.3s ease, background-color 0.3s ease;
      }
    }

    /* === Mobile (≤ 768px) === */
    @media screen and (max-width: 768px) {
      #scrollBottomBtn {
        position: fixed;
        top: 152px;
        left: 10px;
        z-index: 9999;
        background-color: #064b74;
        color: #fff;
        border: none;
        padding: 10px 10px;
        font-size: 14px;
        cursor: pointer;
        border-radius: 6px;
        transition: opacity 0.3s ease, background-color 0.3s ease;
      }
    }

    #scrollBottomBtn:hover {
      background-color: #444;
    }

    #scrollBottomBtn.hidden {
      opacity: 0;
      visibility: hidden;
    }
    </style>

    <button id="scrollBottomBtn" title="Aller en bas">⬇️</button>

    <script>
    const scrollBottomBtn = document.getElementById('scrollBottomBtn');

    // Clique -> descendre en bas
    scrollBottomBtn.addEventListener('click', () => {
        window.scrollTo({
            top: document.body.scrollHeight,
            behavior: 'smooth'
        });
    });

    // Masquer le bouton quand on est déjà en bas
    window.addEventListener('scroll', () => {
        const scrollPosition = window.scrollY + window.innerHeight;
        const pageHeight = document.body.scrollHeight;

        // Si on est à 100px du bas → cacher le bouton
        if (pageHeight - scrollPosition < 100) {
            scrollBottomBtn.classList.add('hidden');
        } else {
            scrollBottomBtn.classList.remove('hidden');
        }
    });
    </script>
    <?php
}
add_action('wp_footer', 'scroll_bottom_button_fixed');



	

?>