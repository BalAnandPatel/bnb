$(function(){
	$("#SponsrErrMsg").hide();
	$("#fldvSpUId").blur(getSponsorName);
});

function getSponsorName(){
	var SponsrErrMsg = $('#SponsrErrMsg');
	SponsrErrMsg.html("");
	var fldvSpUId = $("#fldvSpUId").val();
	
	if(fldvSpUId!=""){
		var URL_RQST = JsURLPath+"json/json_listing.php?StrType=CHECK_SPONSOR&fldvSpUId="+fldvSpUId;
		$.getJSON(URL_RQST, function(JsonVal){
			if(JsonVal){
				if(JsonVal.fldvFullName != ""){
					$("#SponsrErrMsg").hide();
					$("#fldvSPName").val(JsonVal.fldvFullName);
					//SponsrErrMsg.html('<span class="txtgrn">'+JsonVal.fldvFullName+'</span>');
				}else{
					$("#SponsrErrMsg").show();
					SponsrErrMsg.html("<span class='txtred'>Sorry, Invalid Sponsor ID.</span>");
					$("#fldvSPName").val("");
					return false;
				}
			}else{
				$("#SponsrErrMsg").show();
				SponsrErrMsg.html("<span class='txtred'>Sorry, Invalid Sponsor ID.</span>");
				$("#fldvSPName").val("");
				return false;
			}
		});
	}else{
		$("#SponsrErrMsg").show();
		SponsrErrMsg.html("<span class='txtred'>Please Enter Your Sponsor ID.</span>");
		$("#fldvSPName").val("");
		return false;
	}
}