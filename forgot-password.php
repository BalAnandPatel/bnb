<!DOCTYPE html>
<html lang="en">
<meta http-equiv="content-type" content="text/html;charset=UTF-8" /><!-- /Added by HTTrack -->
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Rapid Forex- Forgot Password</title>
<link rel="stylesheet" href="assets/login.css">
<script language="javascript" type="text/javascript" src="java_script/genvalidator.js"></script>
</head>
<body>
<div class="login-container">
  <div class="login-inner"> <a href="index-2.html"> <img src="assets/img/logo.png" alt="Rapid Forex" /> </a>
        <h1>Forgot Password</h1>
    <form name="frmForgotPass" id="frmForgotPass" method="post">
      <label for="fldvUserId">Member ID</label>
      <input type="text" name="fldvUserId" id="fldvUserId" value="" required />
      <label for="fldvPass">Your Registered Mobile No.</label>
      <input name="fldvMobile" id="fldvMobile" value="" type="text" maxlength="10" minlength="10" onKeyPress="return blockNonNumbers(this, event, false, false);" onKeyUp="extractNumber(this,2,false);" required>
      <button type="submit" name="Submit" id="Submit" value="Send Password" onClick="if(confirm('Are you sure you want to submit.')){ return true; } else { return false; }"><span>Send Password</span></button>
    </form>
    <p>Already have a password? <a href="login.html" class="register">Login Here</a></p>
  </div>
</div>
<div class="footer">&copy; 2025 Rapid Forex. All Rights Reserved.</div>
<script language="javascript">
</script>
</body>
</html>