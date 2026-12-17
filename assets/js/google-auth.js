(function(){
  const button=document.querySelector('[data-google-login]');
  if(!button)return;
  const clientId=button.dataset.clientId;
  if(!clientId || clientId.indexOf('YOUR_GOOGLE_')===0)return;
  const script=document.createElement('script');script.src='https://accounts.google.com/gsi/client';script.async=true;script.defer=true;
  script.onload=function(){google.accounts.id.initialize({client_id:clientId,callback:async function(response){
    const body=new URLSearchParams();body.set('credential',response.credential);body.set('csrf_token',button.dataset.csrf);
    button.disabled=true;
    try{const result=await fetch('google-auth.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()});const data=await result.json();if(!data.ok)throw new Error(data.message||'Google sign-in failed.');window.location.href=data.redirect;}
    catch(error){alert(error.message);button.disabled=false;}
  }});google.accounts.id.renderButton(button,{theme:'outline',size:'large',shape:'rectangular',text:'continue_with',width:320});};
  document.head.appendChild(script);
})();
