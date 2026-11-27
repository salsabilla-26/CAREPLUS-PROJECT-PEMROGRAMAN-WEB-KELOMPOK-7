// Data awal, state, penyimpanan (localStorage), dan fungsi bantu
const R={pasien:'Pasien',dokter:'Dokter',apoteker:'Apoteker / Toko Obat',ojek:'Ojek',admin:'Admin'},ST=['Diproses apoteker','Siap diantar','Dalam perjalanan','Selesai'];
const LG='<svg width="26" height="26" viewBox="0 0 24 24"><path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z" fill="var(--pri)"/></svg>';
const seed=()=>({nid:20,users:[
{id:1,role:'admin',name:'Admin CarePlus',email:'admin@careplus.id',pw:'demo123',ok:1},
{id:2,role:'pasien',name:'Dewi Lestari',email:'pasien@careplus.id',pw:'demo123',ok:1},
{id:3,role:'dokter',name:'dr. Andi Pratama',email:'dokter@careplus.id',pw:'demo123',ok:1,d:'Dokter Umum'},
{id:4,role:'dokter',name:'dr. Sari Wulandari, Sp.A',email:'sari@careplus.id',pw:'demo123',ok:1,d:'Dokter Anak'},
{id:5,role:'apoteker',name:'Apotek Sehat Purwokerto',email:'apotek@careplus.id',pw:'demo123',ok:1,d:'SIA-001'},
{id:6,role:'ojek',name:'Budi Santoso',email:'ojek@careplus.id',pw:'demo123',ok:1,d:'Motor R 1234 AB'}],
meds:[[1,'Paracetamol 500 mg','bebas',5000,'demam sakit kepala nyeri gigi'],[2,'Antasida Doen','bebas',6000,'maag nyeri ulu hati kembung'],[3,'Oralit','bebas',3000,'diare mencret dehidrasi'],[4,'CTM 4 mg','bebas',2500,'alergi pilek bersin gatal'],[5,'OBH Combi','bebas',18000,'batuk berdahak'],[6,'Vitamin C 500 mg','bebas',12000,'daya tahan tubuh sariawan flu'],[7,'Salep Hidrokortison 1%','bebas',15000,'gatal ruam kulit'],[8,'Ambroxol 30 mg','bebas',8000,'batuk berdahak'],[9,'Amoxicillin 500 mg','keras',20000,'infeksi bakteri radang tenggorokan'],[10,'Ibuprofen 400 mg','keras',9000,'nyeri radang demam']].map(a=>({id:a[0],n:a[1],g:a[2],p:a[3],t:a[4]})),consults:[],orders:[],bmi:[]});
function load(){try{const s=localStorage.getItem('cp1');if(s)return JSON.parse(s)}catch(e){}return seed()}
function save(){try{localStorage.setItem('cp1',JSON.stringify(db))}catch(e){}}
let db=load(),S={menu:0,view:'home',uid:0,tab:'',cid:null,q:'',cart:{},mode:'in',role:'pasien',msg:'',ok:'',demoNotice:true};
try{S.uid=+localStorage.getItem('cp1u')||0}catch(e){}
const $=s=>document.querySelector(s),V=id=>document.getElementById(id).value;
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const rp=n=>'Rp'+n.toLocaleString('id-ID'),U=id=>db.users.find(u=>u.id==id),M=id=>db.meds.find(m=>m.id==id),me=()=>U(S.uid);
function find(q){const w=q.toLowerCase().split(/\s+/).filter(x=>x&&x!=='obat');return w.length?db.meds.filter(m=>m.g==='bebas'&&w.every(x=>(m.n+' '+m.t).toLowerCase().includes(x))):[]}
function go(v,m){S.view=v;S.msg='';S.ok='';if(m)S.mode=m;try{location.hash=v}catch(e){}render();scrollTo(0,0)}
function sc(id){const e=document.getElementById(id);if(e)e.scrollIntoView()}
function out(){S.uid=0;try{localStorage.removeItem('cp1u')}catch(e){}go('home')}
function render(){const a=$('#app');a.innerHTML=S.view==='login'?siteHeader()+login():S.view==='app'&&me()?siteHeader()+dash():siteHeader()+home()+foot()}
