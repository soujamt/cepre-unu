{{-- Estilos del carnet con prefijo cn-, para usarlo solo o como segunda hoja de la ficha. --}}
{{-- Mide 186,2 × 62 mm, lo que entra en la mica: cada cara, 93,1 × 62 mm. Los tres bordes de 0,4 mm se suman a los anchos, --}}
{{-- y la franja y el cuerpo, a los bordes de arriba y abajo. Con los datos más largos el carnet no debe crecer: medirlo al cambiarlo. --}}
        .cn-carnet { width: 185mm; border: 0.4mm solid #2e7d1e; border-collapse: collapse; font-size: 10.5px; }
        .cn-carnet table { border-collapse: collapse; }
        .cn-carnet td { vertical-align: top; padding: 0; }
        .cn-carnet td.cn-izq { width: 92.5mm; border-right: 0.4mm solid #2e7d1e; }
        .cn-carnet td.cn-der { width: 92.5mm; vertical-align: middle; }
        .cn-franja { width: 100%; background: #3fa52b; }
        .cn-carnet .cn-franja td { height: 18mm; vertical-align: middle; }
        .cn-t1 { font-size: 13.5px; font-weight: bold; color: #f4ea3a; }
        .cn-t2 { font-size: 12px; color: #fff; }
        .cn-t3 { font-size: 15px; color: #fff; }
        .cn-proceso { font-size: 12.5px; font-weight: bold; color: #f4ea3a; }
        .cn-cuerpo { position: relative; }
        .cn-marca { position: absolute; left: 90px; top: 33px; width: 92px; opacity: 0.09; }
        .cn-carnet table.cn-cuerpo-tabla { width: 100%; }
        .cn-carnet td.cn-col-datos { height: 43.2mm; vertical-align: middle; padding: 0 8px 0 10px; }
        .cn-carnet td.cn-col-foto { width: 81px; height: 43.2mm; vertical-align: middle; padding: 0 12px 0 0; }
        .cn-carnet table.cn-datos { width: 100%; }
        .cn-datos td { padding: 1.4px 0; font-size: 10px; line-height: 1.15; }
        .cn-datos .cn-et { width: 68px; }
        .cn-datos .cn-dos { width: 8px; }
        .cn-foto { width: 81px; height: 108px; text-align: center; color: #999; font-size: 8px; border: 1px solid #bbb; }
        .cn-foto.cn-con-foto { border-color: #2e7d1e; }
        .cn-foto img { width: 81px; height: 108px; }
        .cn-pie-foto { text-align: center; font-size: 8px; line-height: 1.25; margin-top: 3px; }
        .cn-carnet td.cn-col-firma { padding: 0 0 0 10px; }
        .cn-carnet td.cn-col-qr { width: 124px; padding: 0 10px 0 2px; text-align: center; }
        .cn-firma { height: 100px; text-align: center; }
        .cn-firma img { max-height: 100px; max-width: 165px; }
        .cn-director { font-size: 9.5px; text-align: center; line-height: 1.3; }
        .cn-nota { font-size: 8px; text-align: center; padding: 6px 14px 0; }
