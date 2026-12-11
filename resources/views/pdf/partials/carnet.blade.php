{{-- Un carnet: $carnet (datos del postulante) y $logo, $firma, $director, $cargo, $nota. --}}
<table class="cn-carnet">
    <tr>
        <td class="cn-izq">
            <table class="cn-franja">
                <tr>
                    <td style="width: 62px; padding: 0 4px 0 10px;">@if ($logo)<img src="{{ $logo }}" alt="" style="width: 48px;" />@endif</td>
                    <td style="text-align: center; padding: 0 8px 0 0;">
                        <div class="cn-t1">UNIVERSIDAD NACIONAL DE UCAYALI</div>
                        <div class="cn-t2">CARNET PREUNIVERSITARIO</div>
                        <div class="cn-t3">CEPRE-UNU</div>
                        @if ($carnet['proceso'])
                            <div class="cn-proceso">PROCESO {{ $carnet['proceso'] }}</div>
                        @endif
                    </td>
                </tr>
            </table>
            <div class="cn-cuerpo">
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="cn-marca" />
                @endif
                <table class="cn-cuerpo-tabla">
                    <tr>
                        {{-- Los datos largos, como el nombre de una carrera, pasan a la línea siguiente sin llegar a la foto. --}}
                        <td class="cn-col-datos">
                            <table class="cn-datos">
                                <tr><td class="cn-et">TURNO</td><td class="cn-dos">:</td><td>{{ $carnet['turno'] }}</td></tr>
                                <tr><td class="cn-et">MODALIDAD</td><td class="cn-dos">:</td><td>{{ $carnet['modalidad'] }}</td></tr>
                                <tr><td class="cn-et">CARRERA</td><td class="cn-dos">:</td><td>{{ $carnet['carrera'] }}</td></tr>
                                <tr><td class="cn-et">DOCUMENTO</td><td class="cn-dos">:</td><td>{{ $carnet['documento'] }}</td></tr>
                                <tr><td class="cn-et">APELLIDOS</td><td class="cn-dos">:</td><td>{{ $carnet['apellidos'] }}</td></tr>
                                <tr><td class="cn-et">NOMBRES</td><td class="cn-dos">:</td><td>{{ $carnet['nombres'] }}</td></tr>
                            </table>
                        </td>
                        <td class="cn-col-foto">
                            <div @class (['cn-foto', 'cn-con-foto' => $carnet['foto']])>
                                @if ($carnet['foto'])
                                    <img src="{{ $carnet['foto'] }}" alt="" />
                                @else
                                    <br /><br /><br /><br /><br />SIN FOTO
                                @endif
                            </div>
                            <div class="cn-pie-foto">{{ $carnet['sede'] }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </td>
        <td class="cn-der">
            <table style="width: 100%;">
                <tr>
                    <td class="cn-col-firma">
                        <div class="cn-firma">
                            @if ($firma)
                                <img src="{{ $firma }}" alt="" />
                            @endif
                        </div>
                        <div class="cn-director">{{ $director }}</div>
                        <div class="cn-director">{{ $cargo }}</div>
                    </td>
                    <td class="cn-col-qr">
                        <img src="{{ $carnet['qr'] }}" alt="" style="width: 120px; height: 120px;" />
                    </td>
                </tr>
            </table>
            @if ($nota)
                <div class="cn-nota">Nota: {{ $nota }}</div>
            @endif
        </td>
    </tr>
</table>
