<?php
// Guard: only reachable mid-login. Bounce back to login otherwise.
session_start();
if (empty($_SESSION['pending_user_id'])) {
    header('Location: login.html');
    exit;
}
$maskedEmail = $_SESSION['pending_user_email'] ?? '';
if ($maskedEmail && strpos($maskedEmail, '@') !== false) {
    [$name, $domain] = explode('@', $maskedEmail, 2);
    $maskedEmail = substr($name, 0, 2) . str_repeat('*', max(strlen($name) - 2, 1)) . '@' . $domain;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Verify Code - Ram-Yum</title>
<link rel="stylesheet" href="login.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  .verify-container {
    position: relative; z-index: 2; min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
  }
  .otp-card {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    position: relative; max-width: 480px; margin: 120px auto;
    background: #fff9e6; border: 5px solid var(--ram-red); border-radius: 25px;
    padding: 2.6rem 2.2rem; box-shadow: 0 20px 40px rgba(117,7,25,0.3);
  }
  .otp-card h2 { 
  color: var(--ram-red); 
  margin: 0 0 6px; 
  font-weight: 900; 
}
  .otp-card p { 
    color: #444; 
    margin: 0 0 20px; 
    text-align: center; 
}
  .otp-inputs { 
    display: flex; 
    gap: 10px; 
    margin-bottom: 20px; 
}
  .otp-inputs input {   
    width: 48px; 
    height: 58px; 
    text-align: center; 
    font-size: 1.6rem; 
    font-weight: 800;
    
    border: 3px solid var(--ram-red); 
    border-radius: 12px; 
    background: #fff9e6; 
    color: #333;
  }
  .otp-inputs input:focus { 
    outline: none; 
    border-color: #000; 
}
  .otp-actions { 
    display: flex; 
    flex-direction: column; 
    align-items: center; 
    gap: 8px; 
}
  .otp-actions button.link-btn {
    background: none; 
    border: none; 
    color: var(--ram-red); 
    font-weight: 700; 
    cursor: pointer; 
    text-decoration: underline;
  }
  .otp-actions button.link-btn:disabled { 
    color: #999; 
    cursor: not-allowed; 
    text-decoration: none; 
}
  .otp-error { 
    color: var(--ram-red); 
    font-weight: 700; 
    min-height: 20px; 
    margin-bottom: 6px; 
  }
</style>
</head>
<body>
<div class="verify-container">
  <div class="otp-card">
    <h2>Enter Verification Code</h2>
    <p>We sent a 6-digit code to <strong><?= htmlspecialchars($maskedEmail) ?></strong>. It expires in 5 minutes.</p>
    <div class="otp-error" id="otpError"></div>
    <form id="otpForm">
      <div class="otp-inputs" id="otpInputs">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit">
        <input type="text" inputmode="numeric" maxlength="1" class="otp-digit">
      </div>
      <button type="submit" class="btn-login2" id="verifyBtn">VERIFY<span class="logd"></span></button>
    </form>
    <div class="otp-actions">
      <button type="button" class="link-btn" id="resendBtn">Resend code</button>
    </div>
  </div>
</div><!-- /.verify-container -->
<script src="verify.js"></script>
</body>
</html>