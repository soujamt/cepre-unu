<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <title>Lista de estudiantes por aula</title>
    <style>
        @page { margin: 26px 30px 30px 30px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5px; color: #111; }
        table { border-collapse: collapse; width: 100%; }
        .encabezado td { vertical-align: middle; }
        .titulo { text-align: center; font-weight: bold; line-height: 1.3; }
        .titulo .uni { font-size: 15px; }
        .titulo .sub { font-size: 12.5px; }
        .resumen { margin: 10px 0 8px; font-size: 11px; }
        .resumen td { padding: 2px 0; }
        .lista th, .lista td { border: 1px solid #333; padding: 4px 5px; }
        .lista th { background: #e8efe6; font-size: 9.5px; text-align: center; }
        .lista td { font-size: 9.5px; }
        .centro { text-align: center; }
        .firma { width: 110px; }
        .pie { margin-top: 6px; font-size: 8.5px; color: #555; }
        .salto { page-break-after: always; }
    </style>
</head>
<body>
    @foreach ($aulas as $aula)
        <table class="encabezado">
            <tr>
                <td style="width: 70px;">@if ($logo)<img src="{{ $logo }}" alt="" style="width: 62px;" />@endif</td>
                <td class="titulo">
                    <div class="uni">UNIVERSIDAD NACIONAL DE UCAYALI</div>
                    <div class="sub">CENTRO PREUNIVERSITARIO · LISTA DE ESTUDIANTES</div>
                    <div class="sub">PROCESO {{ $proceso }}</div>
                </td>
                <td style="width: 70px;"></td>
            </tr>
        </table>

        <table class="resumen">
            <tr>
                <td><strong>AULA:</strong> {{ $aula['nombre'] }} ({{ $aula['ubicacion'] }})</td>
                <td><strong>TURNO:</strong> {{ $turno }}</td>
                <td style="text-align: right;"><strong>ESTUDIANTES:</strong> {{ count($aula['estudiantes']) }} de {{ $aula['capacidad'] }}</td>
            </tr>
            @if ($aula['enlace'])
                <tr><td colspan="3"><strong>ENLACE DE LA CLASE:</strong> {{ $aula['enlace'] }}</td></tr>
            @endif
        </table>

        <table class="lista">
            <tr>
                <th style="width: 24px;">N°</th>
                <th style="width: 62px;">CÓDIGO</th>
                <th style="width: 30%;">APELLIDOS Y NOMBRES</th>
                <th style="width: 62px;">DNI</th>
                <th>CARRERA</th>
                <th style="width: 50px;">ESTADO</th>
                <th class="firma">FIRMA</th>
            </tr>
            @forelse ($aula['estudiantes'] as $estudiante)
                <tr>
                    <td class="centro">{{ $loop->iteration }}</td>
                    <td class="centro">{{ $estudiante['codigo'] }}</td>
                    <td>{{ $estudiante['nombre'] }}</td>
                    <td class="centro">{{ $estudiante['documento'] }}</td>
                    <td>{{ $estudiante['carrera'] }}</td>
                    <td class="centro">{{ $estudiante['estado'] }}</td>
                    <td class="firma"></td>
                </tr>
            @empty
                <tr><td colspan="7" class="centro">Sin estudiantes asignados.</td></tr>
            @endforelse
        </table>
        <p class="pie">Generado el {{ $generado }}. La lista refleja las inscripciones vigentes al momento de imprimirla.</p>

        @if (! $loop->last)
            <div class="salto"></div>
        @endif
    @endforeach

    @if (count($aulas) === 0)
        <p>El turno no tiene aulas asignadas en el proceso {{ $proceso }}.</p>
    @endif
</body>
</html>
