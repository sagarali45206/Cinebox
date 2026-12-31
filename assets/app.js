const downloadButton=document.getElementById('downloadBtn');
let apkUrl=downloadButton.dataset.apk;

async function loadRelease(){
  try{
    const response=await fetch('latest.json',{cache:'no-store'});
    if(!response.ok) return;
    const release=await response.json();
    if(release.version){
      document.getElementById('version').textContent=release.version;
      document.getElementById('versionHero').textContent=release.version;
    }
    if(release.apk) apkUrl=release.apk;
    if(release.releaseNote){
      document.getElementById('downloadNote').textContent=release.releaseNote;
    }
  }catch(e){/* Static fallback remains visible when offline. */}
}
document.getElementById('year').textContent=new Date().getFullYear();
document.getElementById('menu').addEventListener('click',()=>document.getElementById('navlinks').classList.toggle('open'));
document.querySelectorAll('#navlinks a').forEach(a=>a.addEventListener('click',()=>document.getElementById('navlinks').classList.remove('open')));
loadRelease();

const downloadDialog=document.getElementById('downloadDialog');
const downloadForm=document.getElementById('downloadDetailsForm');
const downloadStatus=document.getElementById('downloadFormStatus');
const downloadSubmit=document.getElementById('downloadSubmit');
const thankYouDialog=document.getElementById('thankYouDialog');
const downloadConsent=document.getElementById('downloadConsent');

function recordDownloadClick(){
  if(!navigator.sendBeacon('/api/download-click.php','')){
    fetch('/api/download-click.php',{method:'POST',keepalive:true})
      .catch(error=>console.error('Could not record APK download click.',error));
  }
}

downloadButton.addEventListener('click',event=>{
  event.preventDefault();
  recordDownloadClick();
  downloadStatus.textContent='';
  downloadConsent.checked=false;
  downloadDialog.showModal();
  document.getElementById('downloadName').focus();
});
document.getElementById('downloadDialogClose').addEventListener('click',()=>downloadDialog.close());
document.getElementById('thankYouClose').addEventListener('click',()=>thankYouDialog.close());

downloadForm.addEventListener('submit',async event=>{
  event.preventDefault();
  downloadSubmit.disabled=true;
  downloadStatus.textContent='Saving your details...';

  const formData=new FormData(downloadForm);
  try{
    const response=await fetch('/api/download-request.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body:JSON.stringify({
        name:formData.get('name'),
        email:formData.get('email'),
        country:formData.get('country'),
        consent:formData.get('consent')==='on',
        website:formData.get('website')
      })
    });
    if(!response.ok) throw new Error('The download request could not be saved.');
    const resolvedDownload=new URL(apkUrl,window.location.href);
    const downloadName=resolvedDownload.pathname.split('/').pop()||'Cinebox.apk';
    const manualDownload=document.getElementById('manualDownload');
    manualDownload.href=resolvedDownload.href;
    manualDownload.download=downloadName;
    downloadDialog.close();
    downloadForm.reset();
    thankYouDialog.showModal();

    const downloadLink=document.createElement('a');
    downloadLink.href=resolvedDownload.href;
    downloadLink.download=downloadName;
    downloadLink.hidden=true;
    document.body.appendChild(downloadLink);
    downloadLink.click();
    downloadLink.remove();
  }catch(error){
    downloadStatus.textContent='We could not save your details, so the download has not started. Please try again.';
  }finally{
    downloadSubmit.disabled=false;
  }
});

const screenshots=[
  ['Screenshot_2026-12-30-15-08-01-94_ff7617020f1d4ac7b240bcad679be48d.jpg','Discover','Explore featured titles and trending picks.'],
  ['Screenshot_2026-12-30-15-08-16-58_ff7617020f1d4ac7b240bcad679be48d.jpg','Movies','Browse movies by category and popularity.'],
  ['Screenshot_2026-12-30-15-09-12-64_ff7617020f1d4ac7b240bcad679be48d.jpg','Live TV','Browse live channels and categories.'],
  ['Screenshot_2026-12-30-15-09-50-93_ff7617020f1d4ac7b240bcad679be48d.jpg','Series','Explore series and discover episodes.'],
  ['Screenshot_2026-12-30-15-10-29-67_ff7617020f1d4ac7b240bcad679be48d.jpg','Title details','View details and playback options for a movie.'],
  ['Screenshot_2026-12-30-15-12-22-13_ff7617020f1d4ac7b240bcad679be48d.jpg','Series details','See series information, seasons and audio options.'],
  ['Screenshot_2026-12-30-15-10-44-21_ff7617020f1d4ac7b240bcad679be48d.jpg','Download options','Choose a source and start an offline download.'],
  ['Screenshot_2026-12-30-09-47-44-13_ff7617020f1d4ac7b240bcad679be48d.jpg','Active downloads','Track download progress and storage use.'],
  ['Screenshot_2026-12-30-15-10-05-22_ff7617020f1d4ac7b240bcad679be48d.jpg','Offline library','Manage titles ready to watch offline.'],
  ['Screenshot_2026-12-30-15-11-18-61_ff7617020f1d4ac7b240bcad679be48d.jpg','Video player','Watch with playback controls and quality settings.']
];

const screenshotGrid=document.getElementById('screenshotGrid');
screenshots.forEach(([file,title,description],index)=>{
  const card=document.createElement('article');
  card.className='app-shot';
  const image=document.createElement('img');
  image.src=`assets/screenshots/${file}`;
  image.alt=`CineBox ${title.toLowerCase()} screen`;
  image.loading='lazy';
  const caption=document.createElement('div');
  caption.className='shot-caption';
  caption.innerHTML=`<span>${String(index+1).padStart(2,'0')}</span><div><strong>${title}</strong><small>${description}</small></div>`;
  card.append(image,caption);
  screenshotGrid.appendChild(card);
});