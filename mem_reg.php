<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>BNB-Chain</title>

<!-- ===== STYLES (UNCHANGED) ===== -->
<style>
  *{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI','Helvetica Neue',sans-serif;}
  body{background-color:#0F1B39;min-height:100vh;display:flex;justify-content:center;align-items:center;padding:20px;}
  .login-container{background:linear-gradient(135deg,#F8F4AD,#F8F4AD,#F8F4AD);padding:2px;border-radius:20px;width:700px;max-width:95%;box-shadow:0 0 20px #FFD70055;position:relative;}
  .login-inner{background-color:#0F1B39;padding:40px 30px;border-radius:18px;text-align:center;color:#fff;}
  .login-inner img{max-width:120px;margin-bottom:15px;}
  .login-inner h1{font-size:24px;margin-bottom:30px;color:#fff;}
  .form__grp{margin-bottom:20px;text-align:left;}
  .form__grp label{display:block;margin-bottom:6px;font-weight:500;color:#fff;}
  .form__grp input,.form__grp select{width:100%;padding:12px 14px;border-radius:8px;background:#fff;color:#000;font-size:15px;}
  .select-wrapper{position:relative;}
  .accout{color:#fff;margin:20px 0;font-size:14px;}
  .accout a{color:#F8F4AD;font-weight:bold;text-decoration:none;}
  .cmn--btn{background:linear-gradient(90deg,#1d8140,#F8F4AD);color:#000;padding:12px;border:none;width:100%;font-size:16px;border-radius:8px;font-weight:bold;cursor:pointer;}
  .row{display:flex;flex-wrap:wrap;gap:20px;}
  .col-lg-6{width:48%;}
  .col-lg-12{width:100%;}
  @media(max-width:600px){.col-lg-6,.col-lg-12{width:100%;}}
  .txtred{font-size:14px;color:#FF3300;}
  .txtgrn{font-size:14px;color:#006600;}
</style>

<!-- ===== SCRIPTS (UNCHANGED) ===== -->
<script src="assets/js/jquery-3.6.0.min.js"></script>
<script src="java_script/genvalidator.js"></script>
<script src="java_script/inc_common.js"></script>

<link rel="stylesheet" href="validator/validationEngine.jquery.css"/>
<script src="validator/jquery.validationEngine-en.js"></script>
<script src="validator/jquery.validationEngine.js"></script>

<script>
$(function(){
  $("#frmmbrreg").validationEngine();
  $("#fldvSpUId").on("keyup change", function(){
    let spid=$(this).val().trim();
    if(spid===""){ $("#fldvSPName").val(""); $("#SponsrErrMsg").html(""); return; }
    $.getJSON("get_sponsor.php",{sponsor_id:spid},function(d){
      if(d.status==="success"){
        $("#fldvSPName").val(d.name);
        $("#SponsrErrMsg").html("<span class='txtgrn'>Valid Sponsor</span>");
      }else{
        $("#fldvSPName").val("");
        $("#SponsrErrMsg").html("<span class='txtred'>Invalid Sponsor ID</span>");
      }
    });
  });
});
</script>
</head>

<body>
<div class="login-container">
<div class="login-inner">
<img src="assets/img/logo.png" alt="Logo"/>
<h1>Register Member</h1>

<form method="post" action="mem_reg_post.php" name="frmmbrreg" id="frmmbrreg">
<div class="row">

<!-- Sponsor ID -->
<div class="col-lg-6">
<div class="form__grp">
<label>Sponsor ID</label>
<input type="text" name="fldvSpUId" id="fldvSpUId" class="validate[required]">
<div id="SponsrErrMsg"></div>
</div>
</div>

<!-- Sponsor Name -->
<div class="col-lg-6">
<div class="form__grp">
<label>Sponsor Name</label>
<input type="text" name="fldvSPName" id="fldvSPName" readonly class="validate[required]">
</div>
</div>

<!-- Full Name -->
<div class="col-lg-6">
<div class="form__grp">
<label>Full Name</label>
<input type="text" name="fldvFullName" class="validate[required]">
</div>
</div>

<!-- Email -->
<div class="col-lg-6">
<div class="form__grp">
<label>Email</label>
<input type="email" name="fldvEmail" class="validate[required]">
</div>
</div>

<!-- Country (FULL LIST) -->
<div class="col-lg-6">
<div class="form__grp">
<label>Country</label>
<div class="select-wrapper">
<select name="fldvCountry" class="validate[required]">
<option value="">Select Country</option>
<option>Afghanistan</option><option>Albania</option><option>Algeria</option>
<option>Argentina</option><option>Australia</option><option>Austria</option>
<option>Bangladesh</option><option>Belgium</option><option>Brazil</option>
<option>Canada</option><option>China</option><option>Denmark</option>
<option>Egypt</option><option>France</option><option>Germany</option>
<option>India</option><option>Indonesia</option><option>Italy</option>
<option>Japan</option><option>Malaysia</option><option>Mexico</option>
<option>Nepal</option><option>Netherlands</option><option>Nigeria</option>
<option>Pakistan</option><option>Philippines</option><option>Russia</option>
<option>Saudi Arabia</option><option>Singapore</option><option>South Africa</option>
<option>South Korea</option><option>Spain</option><option>Sri Lanka</option>
<option>Sweden</option><option>Switzerland</option><option>Thailand</option>
<option>Turkey</option><option>UAE</option><option>UK</option>
<option>USA</option><option>Vietnam</option>
</select>
</div>
</div>
</div>

<!-- Password -->
<div class="col-lg-6">
<div class="form__grp">
<label>Password</label>
<input type="password" name="fldvPassword" class="validate[required]">
</div>
</div>

<!-- Confirm Password -->
<div class="col-lg-6">
<div class="form__grp">
<label>Confirm Password</label>
<input type="password" name="fldvCPassword" class="validate[required]">
</div>
</div>

</div>

<button type="submit" class="cmn--btn" onclick="return confirm('Are you sure?')">
Signup
</button>
</form>

<p class="accout">Already have an account? <a href="login.html">Login</a></p>

</div>
</div>
</body>
</html>
