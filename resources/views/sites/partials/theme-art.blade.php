<svg class="site-illustration" viewBox="0 0 640 520" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect x="30" y="24" width="580" height="472" rx="38" fill="var(--site-art-bg)"/>
    <circle cx="480" cy="135" r="72" fill="var(--site-art-accent)" opacity=".12"/>
    <circle cx="152" cy="399" r="48" fill="var(--site-art-accent)" opacity=".1"/>
    @if($theme === 'coffee_shop')
        <ellipse cx="153" cy="151" rx="48" ry="27" transform="rotate(-32 153 151)" fill="var(--site-art-accent)" opacity=".78"/>
        <path d="M136 169c19-20 36-32 58-43" stroke="var(--site-art-bg)" stroke-width="7" stroke-linecap="round"/>
        <ellipse cx="481" cy="382" rx="38" ry="21" transform="rotate(25 481 382)" fill="var(--site-art-accent)" opacity=".62"/>
        <path d="M449 374c19 13 34 21 54 28" stroke="var(--site-art-bg)" stroke-width="6" stroke-linecap="round"/>
        <path d="M199 218h235l-21 169c-3 23-22 40-45 40h-103c-23 0-42-17-45-40l-21-169Z" fill="var(--site-art-card)" stroke="var(--site-art-accent)" stroke-width="9"/>
        <path d="M434 246h27c35 0 53 24 48 53-4 24-21 39-48 39h-35" stroke="var(--site-art-accent)" stroke-width="13" stroke-linecap="round"/>
        <path d="M241 218c0-25 16-38 16-62m69 62c0-25 16-38 16-62m68 62c0-25 16-38 16-62" stroke="var(--site-art-accent)" stroke-width="8" stroke-linecap="round" opacity=".6"/>
        <path d="M230 262h172" stroke="var(--site-art-accent)" stroke-width="7" stroke-linecap="round" opacity=".3"/>
    @elseif($theme === 'bakery')
        <path d="M138 342c14-82 76-153 182-156 77-2 137 42 167 104 17 35 14 67-8 88-19 18-51 26-88 20-40 29-112 42-178 26-55-13-86-41-75-82Z" fill="var(--site-art-card)" stroke="var(--site-art-accent)" stroke-width="9"/>
        <path d="M205 311c16-34 40-62 73-81m13 131c17-41 43-75 81-100m10 128c20-33 42-56 70-74" stroke="var(--site-art-accent)" stroke-width="12" stroke-linecap="round" opacity=".58"/>
        <path d="M139 351c49 13 94 15 137 5m48 48c52-6 97-23 141-53" stroke="var(--site-art-bg)" stroke-width="8" stroke-linecap="round"/>
        <circle cx="202" cy="147" r="24" fill="var(--site-art-accent)" opacity=".55"/>
        <circle cx="467" cy="138" r="16" fill="var(--site-art-accent)" opacity=".38"/>
        <path d="M158 398c23 13 46 20 68 23" stroke="var(--site-art-accent)" stroke-width="8" stroke-linecap="round" opacity=".4"/>
    @elseif($theme === 'restaurant')
        <circle cx="322" cy="272" r="128" fill="var(--site-art-card)" stroke="var(--site-art-accent)" stroke-width="10"/>
        <circle cx="322" cy="272" r="90" stroke="var(--site-art-accent)" stroke-width="6" opacity=".35"/>
        <path d="M282 274c19-37 60-47 92-21 18 15 25 37 21 58-37 20-84 16-113-10v-27Z" fill="var(--site-art-accent)" opacity=".68"/>
        <path d="M151 167v164m-18-164v51m36-51v51m-18 113v61m345-225c0 52-10 87-33 103v122m0-225v225" stroke="var(--site-art-accent)" stroke-width="10" stroke-linecap="round" opacity=".72"/>
    @elseif($theme === 'technology')
        <rect x="162" y="132" width="316" height="222" rx="22" fill="var(--site-art-card)" stroke="var(--site-art-accent)" stroke-width="10"/>
        <path d="M121 390h398l-30 30H151l-30-30Z" fill="var(--site-art-accent)" opacity=".78"/>
        <circle cx="257" cy="227" r="25" fill="var(--site-art-accent)" opacity=".72"/>
        <circle cx="385" cy="194" r="18" fill="var(--site-art-accent)" opacity=".42"/>
        <circle cx="377" cy="286" r="28" fill="var(--site-art-accent)" opacity=".58"/>
        <path d="m278 220 89-21m-93 42 83 37" stroke="var(--site-art-accent)" stroke-width="8" stroke-linecap="round" opacity=".58"/>
    @elseif($theme === 'healthcare')
        <path d="M320 125c18 0 33 15 33 33v65h65c18 0 33 15 33 33s-15 33-33 33h-65v65c0 18-15 33-33 33s-33-15-33-33v-65h-65c-18 0-33-15-33-33s15-33 33-33h65v-65c0-18 15-33 33-33Z" fill="var(--site-art-accent)" opacity=".75"/>
        <circle cx="320" cy="260" r="166" stroke="var(--site-art-accent)" stroke-width="8" opacity=".22"/>
        <path d="M126 156c-28 25-43 59-43 99m431-103c28 25 43 59 43 99" stroke="var(--site-art-accent)" stroke-width="9" stroke-linecap="round" opacity=".34"/>
    @else
        <rect x="184" y="132" width="272" height="256" rx="38" fill="var(--site-art-card)" stroke="var(--site-art-accent)" stroke-width="9"/>
        <path d="M225 215h188M225 264h144M225 313h164" stroke="var(--site-art-accent)" stroke-width="12" stroke-linecap="round" opacity=".5"/>
        <circle cx="424" cy="164" r="21" fill="var(--site-art-accent)" opacity=".68"/>
    @endif
</svg>
