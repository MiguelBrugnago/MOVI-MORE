<?php
// Coordenadas na escala das ilustrações (640 × 1254), com a origem no eixo do corpo.
// Os segmentos de uma região compartilham o mesmo link e a mesma contagem bilateral.
return [
    'peitoral_clavicular' => ['vista' => 'frente', 'segmentos' => [
        'M7 226 Q32 215 64 218 Q93 239 111 271 C82 255 33 248 7 262 Q5 246 7 226Z',
    ]],
    'peitoral_esternocostal' => ['vista' => 'frente', 'segmentos' => [
        'M7 263 C33 249 82 256 111 272 L115 288 Q109 289 105 298 C97 325 61 332 31 315 Q4 306 7 281Z',
    ]],
    'deltoide_anterior' => ['vista' => 'frente', 'segmentos' => [
        'M71 217 Q89 209 105 215 C129 227 142 264 147 299 Q131 289 118 286 C106 261 89 237 71 217Z',
    ]],
    'deltoide_lateral' => ['vista' => 'frente', 'segmentos' => [
        'M107 216 C136 216 160 239 166 273 Q172 299 163 324 Q160 309 149 299 C143 265 132 235 107 216Z',
    ]],
    'deltoide_posterior' => ['vista' => 'costas', 'segmentos' => [
        'M69 231 Q85 215 116 210 C148 215 167 242 171 274 L169 306 Q156 286 134 277 C101 263 81 251 69 231Z',
    ]],
    'biceps' => ['vista' => 'frente', 'segmentos' => [
        'M115 294 C135 302 153 318 162 348 Q173 379 167 413 Q162 428 153 420 C130 397 116 361 113 330 Q111 309 115 294Z',
    ]],
    'braquial' => ['vista' => 'frente', 'segmentos' => [
        'M163 331 Q180 353 179 381 C181 397 179 414 171 432 L164 440 Q171 420 172 398 Q173 361 163 331Z',
    ]],
    'triceps' => ['vista' => 'costas', 'segmentos' => [
        'M120 282 Q130 278 137 286 C152 314 157 341 153 364 Q151 393 159 411 C140 396 122 362 117 332 Q114 303 120 282Z',
        'M140 284 C165 297 177 327 180 353 Q179 375 182 388 Q171 367 156 348 C157 329 149 305 140 284Z',
    ]],
    'flexores' => ['vista' => 'frente', 'segmentos' => [
        'M144 435 Q151 446 170 455 C187 483 199 532 218 564 L217 575 C207 554 183 524 164 492 Q152 469 144 435Z',
    ]],
    'braquiorradial' => ['vista' => 'frente', 'segmentos' => [
        'M180 398 Q202 416 212 447 C223 488 220 531 228 563 L222 574 Q213 540 200 506 Q180 464 174 441Z',
    ]],
    'extensores' => ['vista' => 'costas', 'segmentos' => [
        'M183 397 C207 415 221 451 228 485 L245 567 Q237 558 230 537 C214 504 195 474 177 450 Q170 439 169 427Z',
        'M145 433 Q161 444 175 456 C195 482 213 532 226 565 L220 577 C197 527 158 493 145 447Z',
    ]],
    'reto_abdominal' => ['vista' => 'frente', 'segmentos' => [
        'M11 318 C22 324 38 327 46 337 C51 345 50 359 45 367 C35 360 19 357 7 359 C4 347 5 329 11 318Z',
        'M7 362 C18 359 37 364 45 371 C50 379 50 395 43 406 C32 405 19 403 7 406 C5 398 4 371 7 362Z',
        'M7 410 C17 405 34 407 43 411 C48 420 48 445 41 451 C32 454 19 454 8 455 C4 448 5 419 7 410Z',
        'M11 458 C23 458 35 456 42 454 C48 474 38 531 29 560 Q16 565 5 564 C4 541 6 484 6 474 Q12 470 11 458Z',
    ]],
    'obliquos' => ['vista' => 'frente', 'segmentos' => [
        'M58 394 Q76 378 90 363 C86 381 83 400 91 423 Q104 459 94 481 Q77 491 62 505 L44 548 Q51 509 51 476 Q52 423 58 394Z',
    ]],
    'serratil' => ['vista' => 'frente', 'segmentos' => [
        'M58 327 Q77 331 99 315 Q97 330 85 340 Q71 340 58 352Z',
        'M57 353 Q75 344 96 333 Q93 346 84 353 Q67 362 55 374Z',
        'M56 374 Q71 361 92 351 Q89 364 78 375 Q66 380 56 392Z',
    ]],
    'infraespinal' => ['vista' => 'costas', 'segmentos' => [
        'M71 240 Q85 259 113 270 Q113 290 101 309 Q76 324 50 309 Q57 273 71 240Z',
    ]],
    'dorsais' => ['vista' => 'costas', 'segmentos' => [
        'M41 315 Q80 325 111 307 Q109 342 93 385 Q80 427 49 460 L23 492 C33 454 29 430 13 395 Q29 365 41 315Z',
    ]],
    'trapezio_superior' => ['vista' => 'costas', 'segmentos' => [
        'M7 119 Q22 133 38 124 Q38 158 42 166 C55 181 81 192 107 204 Q72 208 42 224 Q26 214 6 211Z',
    ]],
    'trapezio_medio' => ['vista' => 'costas', 'segmentos' => [
        'M6 213 Q28 214 42 226 Q68 214 84 212 Q70 220 64 231 Q43 244 29 273 Q19 279 6 285Z',
    ]],
    'trapezio_inferior' => ['vista' => 'costas', 'segmentos' => [
        'M6 288 Q22 281 31 272 Q45 248 62 237 C52 264 41 301 32 330 Q16 360 5 387Z',
    ]],
    'lombar' => ['vista' => 'costas', 'segmentos' => [
        'M7 400 Q15 417 19 439 Q28 466 21 494 L6 518 Q3 485 4 448Z',
    ]],
    'reto_femoral' => ['vista' => 'frente', 'segmentos' => [
        'M79 544 C84 583 103 619 105 664 C108 700 98 746 80 769 C64 741 52 690 56 648 Q61 584 79 544Z',
    ]],
    'vasto_lateral' => ['vista' => 'frente', 'segmentos' => [
        'M101 568 C123 593 133 639 134 680 C136 727 126 771 104 801 L90 818 Q96 792 83 772 C112 719 114 657 101 610Z',
    ]],
    'vasto_medial' => ['vista' => 'frente', 'segmentos' => [
        'M48 646 C48 682 56 727 75 766 Q81 789 69 815 C57 841 40 830 35 807 C28 773 36 707 48 646Z',
    ]],
    'adutores' => ['vista' => 'frente', 'segmentos' => [
        'M50 552 Q60 540 72 527 C57 572 47 621 39 668 L26 732 C16 703 7 664 7 637 Q29 614 50 552Z',
    ]],
    'biceps_femoral' => ['vista' => 'costas', 'segmentos' => [
        'M68 640 Q93 645 115 630 C133 685 130 743 117 797 L110 853 C98 819 77 767 71 723 Q66 681 68 640Z',
    ]],
    'posteriores_mediais' => ['vista' => 'costas', 'segmentos' => [
        'M8 623 Q29 637 63 641 C73 697 64 754 56 793 L44 841 Q37 805 33 766 C26 732 5 672 8 623Z',
    ]],
    'gluteo_maximo' => ['vista' => 'costas', 'segmentos' => [
        'M5 526 C13 503 36 492 50 485 C78 494 99 520 104 554 Q111 595 96 631 C76 648 30 632 8 617 Q0 610 4 578Z',
    ]],
    'gluteos_laterais' => ['vista' => 'costas', 'segmentos' => [
        'M54 483 Q80 470 94 479 C109 495 120 532 108 559 Q102 513 54 483Z',
    ]],
    'gastrocnemio' => ['vista' => 'costas', 'segmentos' => [
        'M72 859 Q86 891 87 937 C90 968 77 995 60 1002 Q49 989 48 965 C47 933 55 889 72 859Z',
        'M99 879 Q121 896 133 936 Q143 976 129 1002 Q109 1009 92 988 C82 969 94 931 99 879Z',
    ]],
    'soleo' => ['vista' => 'costas', 'segmentos' => [
        'M55 991 Q64 1014 72 1007 Q82 1000 87 987 Q97 1008 119 1009 C114 1031 99 1060 91 1101 Q86 1064 75 1041 Q62 1019 55 991Z',
    ]],
    'tibial_anterior' => ['vista' => 'frente', 'segmentos' => [
        'M105 888 C124 916 132 951 130 985 Q124 1040 109 1103 L104 1134 Q105 1066 97 1012 C92 970 94 924 105 888Z',
    ]],
    'pescoco' => ['vista' => 'frente', 'segmentos' => [
        'M34 143 Q38 154 39 170 C32 186 20 206 10 217 L6 218 Q17 185 27 158Z',
    ]],
    'tensor_fascia_lata' => ['vista' => 'frente', 'segmentos' => [
        'M100 492 C110 503 120 534 120 561 Q115 566 114 589 C102 568 88 544 82 524 Q83 508 100 492Z',
    ]],
];
