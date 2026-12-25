/**
 * Estrés por frío — NB/ISO 11079:2018 (idéntica a ISO 11079:2007)
 * Cálculo de IREQ, aislamiento de ropa requerido, tiempo máximo de exposición (Dlim)
 * y temperatura de enfriamiento por viento (Twc).
 *
 * Sin dependencias. Funciona en navegador, Node.js y React Native.
 * Uso:  const r = calcularEstresFrio({ ta: -10, tr: -10, va: 2, hr: 85, M: 90, clo: 2.5 });
 */
(function (global) {
  'use strict';

  // Presión de vapor de saturación (kPa) a la temperatura t (°C)
  function psat(t) {
    return 0.1333 * Math.exp(18.6686 - 4030.183 / (t + 235));
  }

  // Busca por bisección el x donde f(x) cambia de signo
  function biseccion(f, lo, hi) {
    var flo = f(lo);
    for (var i = 0; i < 200; i++) {
      var mid = (lo + hi) / 2;
      var fmid = f(mid);
      if ((fmid > 0) === (flo > 0)) { lo = mid; flo = fmid; } else { hi = mid; }
    }
    return (lo + hi) / 2;
  }

  var CLO = 0.155;          // 1 clo = 0,155 m²·K/W
  var SIGMA = 5.67e-8;      // Stefan-Boltzmann
  var EMIS = 0.97;          // emisividad de la ropa (Anexo A.7)
  var AR_AD = 0.77;         // fracción radiante efectiva del cuerpo
  var Q_LIM = 40;           // 144 kJ/m² = 40 W·h/m² (Anexo B)

  /**
   * @param {object} d
   *   ta   Temperatura del aire (°C)                         — obligatorio
   *   tr   Temperatura radiante media (°C)                   — si no hay, usar ta
   *   va   Velocidad del aire medida en el puesto (m/s)      — obligatorio
   *   hr   Humedad relativa (%)                              — obligatorio (bajo -5 °C se puede usar 50)
   *   M    Tasa metabólica (W/m²)                            — de la tabla de actividades
   *   W    Trabajo mecánico (W/m²)                           — normalmente 0
   *   clo  Aislamiento básico de la ropa usada (clo)         — de la tabla de vestimenta
   *   ap   Permeabilidad al aire de la capa exterior (l/m²s) — por defecto 8
   *   vw   Velocidad al caminar (m/s)                        — por defecto 0 (se calcula por actividad)
   */
  function calcularEstresFrio(d) {
    var avisos = [];
    var ta = Number(d.ta);
    var tr = (d.tr === undefined || d.tr === null || d.tr === '') ? ta : Number(d.tr);
    var vaMedida = Number(d.va);
    var rh = Number(d.hr);
    var M = Number(d.M);
    var W = Number(d.W || 0);
    var clo = Number(d.clo);
    var ap = Number(d.ap || 8);
    var vw = Number(d.vw || 0);

    // ---- Rango de aplicación de la norma (7.2) ----
    if (ta > 10) avisos.push('La temperatura del aire es mayor a 10 °C: la norma ISO 11079 no aplica (no hay estrés por frío según este método).');
    if (vaMedida < 0.4) avisos.push('Velocidad del aire menor a 0,4 m/s: se usa 0,4 m/s (mínimo de la norma).');
    if (vaMedida > 18) avisos.push('Velocidad del aire mayor a 18 m/s: se usa 18 m/s (máximo de la norma).');
    if (clo < 0.5) avisos.push('Ropa con menos de 0,5 clo: fuera del rango recomendado por la norma.');
    if (M < 58 || M > 400) avisos.push('Tasa metabólica fuera de 58–400 W/m²: se ajusta al límite.');

    M = Math.min(Math.max(M, 58), 400);
    var va = Math.min(Math.max(vaMedida, 0.4), 18);
    // Movimiento del cuerpo por la actividad (A.14), máximo 0,7 m/s
    var w = Math.min(Math.max(vw, 0.0052 * (M - 58)), 0.7);

    var Icl = clo * CLO;
    // Aislamiento de la capa de aire resultante (A.13)
    var Ia = 0.092 * Math.exp(-0.15 * va - 0.22 * w) - 0.0045;
    // Factor de corrección por viento, movimiento y permeabilidad (A.12)
    var corr = 0.54 * Math.exp(0.075 * Math.log(ap) - 0.15 * va - 0.22 * w) - 0.06 * Math.log(ap) + 0.5;

    var Tex = 29 + 0.2 * ta;                       // aire exhalado (A.3)
    var Pex = psat(Tex);
    var Pa = (rh / 100) * psat(ta);

    function hrad(Tcl) {
      if (Math.abs(Tcl - tr) < 1e-6) Tcl = tr + 1e-6;
      return SIGMA * EMIS * AR_AD * (Math.pow(273 + Tcl, 4) - Math.pow(273 + tr, 4)) / (Tcl - tr);
    }

    // Aislamiento resultante de la ropa usada (A.11)
    var fclUsada = 1 + 1.97 * Icl;
    var Iclr = (Icl + 0.085 / fclUsada) * corr - Ia / fclUsada;

    function nivel(tipo) {
      // Tabla B.1: "mínimo" = sobrecarga alta; "neutro" = sobrecarga baja
      var Tsk = tipo === 'min' ? 33.34 - 0.0354 * M : 35.7 - 0.0285 * M;
      var wet = tipo === 'min' ? 0.06 : 0.001 * M;
      var Psk = psat(Tsk);
      var Hres = 1.73e-2 * M * (Pex - Pa) + 1.4e-3 * M * (Tex - ta);   // respiración (A.1, A.2)

      // IREQ: aislamiento que deja el balance térmico en cero (ec. 8 y 9)
      var balance = function (I) {
        var fcl = 1 + 1.97 * I;
        var Rt = (0.06 / 0.38) * (Ia + I);
        var E = wet * (Psk - Pa) / Rt;
        var Tcl = Tsk - I * (M - W - E - Hres);
        var hr = hrad(Tcl);
        var hc = 1 / Ia - hr;
        return M - W - E - Hres - fcl * hr * (Tcl - tr) - fcl * hc * (Tcl - ta);
      };
      var I = biseccion(balance, 0.0001, 3);
      var fclI = 1 + 1.97 * I;
      // Aislamiento BÁSICO de ropa necesario, comparable con las tablas de vestimenta (A.15)
      var IclReq = ((I + Ia / fclI) / corr - 0.085 / fclI);

      // Dlim: con la ropa usada, cuánto calor pierde el cuerpo por hora (S) (ec. 10, 11, 12)
      var balS = function (S) {
        var Rt = (0.06 / 0.38) * (Ia + Iclr);
        var E = wet * (Psk - Pa) / Rt;
        var Tcl = Tsk - Iclr * (M - W - E - Hres - S);
        var hr = hrad(Tcl);
        var hc = 1 / Ia - hr;
        return M - W - E - Hres - fclUsada * hr * (Tcl - tr) - fclUsada * hc * (Tcl - ta) - S;
      };
      var S = biseccion(balS, -1000, 1000);
      var Dlim = S < 0 ? Q_LIM / -S : null;   // null = sin límite (el cuerpo no se enfría)

      return {
        IREQ_clo: I / CLO,
        ropaBasicaRequerida_clo: IclReq / CLO,
        S_Wm2: S,
        Dlim_h: Dlim,
        Dlim_texto: Dlim === null || Dlim > 8 ? 'Más de 8 h' : formatoHoras(Dlim)
      };
    }

    var min = nivel('min');
    var neu = nivel('neu');
    var IclrClo = Iclr / CLO;

    // ---- Interpretación (5.6 y 7.2 f) ----
    var evaluacion, accion;
    if (IclrClo > neu.IREQ_clo) {
      evaluacion = 'Ropa más que suficiente';
      accion = 'Riesgo de sudoración y sobrecalentamiento. Reducir el aislamiento de la ropa.';
    } else if (IclrClo >= min.IREQ_clo) {
      evaluacion = 'Ropa adecuada';
      accion = 'Sensación de "ligeramente frío" a "neutro". No se requiere acción (evaluar enfriamiento local).';
    } else {
      evaluacion = 'Ropa insuficiente';
      accion = 'Riesgo de hipotermia progresiva. Aumentar el aislamiento de la ropa o limitar la exposición al tiempo máximo indicado.';
    }

    // ---- Enfriamiento local por viento (Anexo D) ----
    // v a 10 m de altura en km/h; si se midió a nivel del suelo se multiplica por 1,5
    var v10 = vaMedida * 1.5 * 3.6;
    var twc = null, riesgoViento = 'No aplica';
    if (v10 > 0) {
      var k = Math.pow(v10, 0.16);
      twc = 13.12 + 0.6215 * ta - 11.37 * k + 0.3965 * ta * k;
      riesgoViento = clasificarTwc(twc);
    }

    // ---- Vías respiratorias (Tabla B.1) ----
    var limResp = M <= 115 ? -20 : -15;
    var respiratorio = ta < (M <= 115 ? -40 : -30)
      ? 'Protección respiratoria muy recomendada'
      : (ta < limResp ? 'Se recomienda protección respiratoria' : 'Sin riesgo respiratorio por frío');

    return {
      entradasUsadas: { ta: ta, tr: tr, va: va, hr: rh, M: M, W: W, clo: clo, ap: ap, vw: w },
      ropaUsadaResultante_clo: IclrClo,
      minimo: min,     // IREQ mínimo (sobrecarga alta)
      neutro: neu,     // IREQ neutro (sobrecarga baja) — el que se usa por defecto para Dlim
      evaluacion: evaluacion,
      accion: accion,
      tiempoMaximoExposicion: neu.Dlim_texto,
      twc_C: twc,
      riesgoViento: riesgoViento,
      respiratorio: respiratorio,
      avisos: avisos
    };
  }

  function clasificarTwc(t) {   // Tabla D.2
    if (t > -10) return 'Sin riesgo de congelación';
    if (t >= -24) return 'Clase 1 — Frío molesto';
    if (t >= -34) return 'Clase 2 — Muy frío, riesgo de congelación de la piel';
    if (t > -60) return 'Clase 3 — Frío intenso, riesgo de congelación en 10 min';
    return 'Clase 4 — Frío extremo, riesgo de congelación en 2 min';
  }

  function formatoHoras(h) {
    var hh = Math.floor(h);
    var mm = Math.round((h - hh) * 60);
    if (mm === 60) { hh += 1; mm = 0; }
    return hh + ' h ' + (mm < 10 ? '0' : '') + mm + ' min';
  }

  // Tabla C.1 — Actividades (W/m²)
  var ACTIVIDADES = [
    { M: 65,  texto: 'Reposo, sentado' },
    { M: 80,  texto: 'Trabajo manual ligero: escribir, digitar, dibujar, inspección' },
    { M: 100, texto: 'Trabajo con manos y brazos, herramientas pequeñas, conducir, caminar sin prisa' },
    { M: 140, texto: 'Manos y brazos a ritmo moderado, montaje de piezas ligeras' },
    { M: 165, texto: 'Trabajo sostenido con manos y brazos (clavar, limar), conducir camiones o maquinaria' },
    { M: 175, texto: 'Brazos y tronco, martillo neumático, empujar carretillas, caminar 4–5 km/h' },
    { M: 230, texto: 'Trabajo intenso: cargar materiales pesados, excavar, caminar 5–6 km/h' },
    { M: 290, texto: 'Ritmo casi máximo: hacha, palear rápido, subir escaleras, caminar en nieve' },
    { M: 400, texto: 'Muy intenso sostenido: emergencia y rescate (máx. 1–2 h)' }
  ];

  // Tabla C.2 — Conjuntos de ropa (aislamiento básico)
  var VESTIMENTA = [
    { clo: 0.5, texto: 'Ropa interior, camisa manga corta, pantalón, medias, zapatos' },
    { clo: 0.6, texto: 'Ropa interior, camisa, pantalón, medias, zapatos' },
    { clo: 0.7, texto: 'Ropa interior, overol, medias, zapatos' },
    { clo: 0.8, texto: 'Ropa interior, camisa, overol, medias, zapatos' },
    { clo: 0.9, texto: 'Ropa interior, camisa, pantalón, guardapolvo, medias, zapatos' },
    { clo: 1.0, texto: 'Ropa interior, polera, camisa, overol, medias largas, zapatos' },
    { clo: 1.1, texto: 'Ropa interior, polera, camisa, pantalón, chaqueta, chaleco, medias, zapatos' },
    { clo: 1.3, texto: 'Ropa interior, camisa, pantalón, chaqueta, overol, medias, zapatos' },
    { clo: 1.4, texto: 'Polera, ropa interior, pantalón y chaqueta aislantes, medias, zapatos' },
    { clo: 1.5, texto: 'Ropa interior, polera, camisa, pantalón, overol aislante, medias largas, zapatos' },
    { clo: 1.6, texto: 'Ropa interior, polera, camisa, pantalón, chaqueta, chamarra, gorro, guantes, medias, zapatos' },
    { clo: 1.9, texto: 'Ropa interior, polera, camisa, pantalón, chaqueta, chamarra, sobrepantalón, medias, zapatos' },
    { clo: 2.0, texto: 'Igual que el anterior + gorro y guantes' },
    { clo: 2.2, texto: 'Polera, ropa interior, pantalón y chaqueta aislantes, sobrepantalón, chamarra, medias, zapatos' },
    { clo: 2.6, texto: 'Igual que el anterior + gorro y guantes' },
    { clo: 3.0, texto: 'Ropa ártica (3 a 4,5 clo)' }
  ];

  /**
   * Temperatura radiante media a partir del termómetro de globo (ISO 7726, globo estándar de 15 cm).
   * Úsela si el equipo da Tg (temperatura de globo) y no da Tr directamente.
   */
  function trDesdeGlobo(tg, ta, va) {
    va = Math.max(Number(va), 0.1);
    return Math.pow(Math.pow(Number(tg) + 273, 4) + 2.5e8 * Math.pow(va, 0.6) * (Number(tg) - Number(ta)), 0.25) - 273;
  }

  var api = { calcularEstresFrio: calcularEstresFrio, trDesdeGlobo: trDesdeGlobo,ACTIVIDADES: ACTIVIDADES, VESTIMENTA: VESTIMENTA };
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  else global.EstresFrio = api;
})(typeof window !== 'undefined' ? window : this);
