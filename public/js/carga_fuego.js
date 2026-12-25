/**
 * Carga de fuego ponderada por ÁREA — un solo cálculo que combina
 * materiales por PESO, por PRODUCCIÓN (superficie) y por ALMACENAMIENTO (volumen).
 *
 *   Qp = ( Σ peso + Σ producción + Σ almacenamiento ) / A × Ra      [Mcal/m²]
 *
 *   peso:            cantidad × peso (kg)              × valor (Mcal/kg) × Ci
 *   produccion:      cantidad × largo × ancho (m²)     × valor (Mcal/m²) × Ci
 *   almacenamiento:  cantidad × largo × ancho × alto (m³) × valor (Mcal/m³) × Ci
 *
 * Reglas:
 *  - Cada ítem usa SOLO la fórmula de su tipo (nunca se suman dos fórmulas para un mismo ítem).
 *  - Cada ítem puede llevar su Ra (riesgo de activación de su actividad). El Ra del ÁREA es el
 *    MAYOR de todos sus ítems, y se aplica UNA sola vez al final (nunca dentro de cada ítem).
 *  - La unidad del valor la pone el sistema según el tipo; el técnico no la escribe.
 *  - Sin macroáreas: el resultado es por área. Las macroáreas se agrupan a mano.
 *
 * Sin dependencias. Navegador, Node.js o React Native.
 */
(function (global) {
  'use strict';

  var MCAL_A_MJ = 4.184;

  var TIPOS = {
    peso:           { unidad: 'Mcal/kg', campos: ['cantidad', 'peso_kg', 'valor'] },
    produccion:     { unidad: 'Mcal/m²', campos: ['cantidad', 'largo', 'ancho', 'valor'] },
    almacenamiento: { unidad: 'Mcal/m³', campos: ['cantidad', 'largo', 'ancho', 'alto', 'valor'] }
  };

  // Coeficiente de peligrosidad del material (Ci)
  var CI = [
    { valor: 1.0, texto: 'Bajo (combustibilidad baja)' },
    { valor: 1.3, texto: 'Medio (combustibilidad media)' },
    { valor: 1.6, texto: 'Alto (combustibilidad alta, inflamables)' }
  ];

  // Riesgo de activación del área (Ra)
  var RA = [
    { valor: 1.0, texto: 'Bajo' },
    { valor: 1.5, texto: 'Medio' },
    { valor: 3.0, texto: 'Alto' }
  ];

  // Niveles de riesgo intrínseco (Mcal/m²) — los mismos umbrales del Excel de Pachabol
  var NIVELES = [
    { hasta: 100,      nivel: 1, riesgo: 'BAJO' },
    { hasta: 200,      nivel: 2, riesgo: 'BAJO' },
    { hasta: 300,      nivel: 3, riesgo: 'MEDIO' },
    { hasta: 400,      nivel: 4, riesgo: 'MEDIO' },
    { hasta: 800,      nivel: 5, riesgo: 'MEDIO' },
    { hasta: 1600,     nivel: 6, riesgo: 'ALTO' },
    { hasta: 3200,     nivel: 7, riesgo: 'ALTO' },
    { hasta: Infinity, nivel: 8, riesgo: 'ALTO' }
  ];

  function num(x) { return (x === null || x === undefined || x === '') ? null : Number(x); }

  /**
   * @param {object} area
   *   codigo, nombre   Identificación del área
   *   largo, ancho     Dimensiones del área (m)  — o superficie_m2 directamente
   *   Ra               (opcional) Ra del área si los ítems no traen Ra
   *   items            [{ tipo, descripcion, cantidad, peso_kg, largo, ancho, alto, valor, Ci, Ra }]
   */
  function calcularCargaFuego(area) {
    var errores = [], avisos = [];
    var A = num(area.superficie_m2);
    if (A === null && num(area.largo) && num(area.ancho)) A = num(area.largo) * num(area.ancho);
    if (!A || A <= 0) errores.push('El área no tiene superficie (largo × ancho).');

    // Ra del área = el mayor Ra entre sus ítems (y el del área, si se indicó)
    var listaRa = (area.items || []).map(function (it) { return num(it.Ra); })
      .concat([num(area.Ra)]).filter(function (x) { return x !== null; });
    var Ra = listaRa.length ? Math.max.apply(null, listaRa) : null;
    (area.items || []).forEach(function (it, i) {
      var r = num(it.Ra);
      if (r !== null && [1, 1.5, 3].indexOf(r) < 0) avisos.push('Ítem ' + (i + 1) + ': Ra = ' + r + ' no es un valor de la tabla (1,0 / 1,5 / 3,0).');
    });
    if (Ra === null) errores.push('Falta el riesgo de activación (Ra): ningún ítem ni el área lo tienen.');
    else if ([1, 1.5, 3].indexOf(Ra) < 0) avisos.push('Ra = ' + Ra + ' no es un valor de la tabla (1,0 / 1,5 / 3,0).');

    var detalle = [];
    var total = { peso: 0, produccion: 0, almacenamiento: 0 };

    (area.items || []).forEach(function (it, i) {
      var n = i + 1;
      var tipo = String(it.tipo || '').toLowerCase();
      var def = TIPOS[tipo];
      if (!def) { errores.push('Ítem ' + n + ': tipo inválido "' + it.tipo + '" (usar peso, produccion o almacenamiento).'); return; }

      var faltan = def.campos.filter(function (c) { var x = num(it[c]); return x === null || x <= 0; });
      var Ci = num(it.Ci);
      if (Ci === null) { Ci = 1; avisos.push('Ítem ' + n + ': sin Ci, se usa 1,0.'); }
      else if ([1, 1.3, 1.6].indexOf(Ci) < 0) avisos.push('Ítem ' + n + ': Ci = ' + Ci + ' no es un valor de la tabla (1,0 / 1,3 / 1,6).');

      if (faltan.length) {
        errores.push('Ítem ' + n + ' (' + (it.descripcion || tipo) + '): faltan datos para ' + tipo + ': ' + faltan.join(', ') + '. No suma a la carga.');
        detalle.push({ n: n, tipo: tipo, descripcion: it.descripcion, unidad: def.unidad, Mcal: 0, completo: false });
        return;
      }

      var q = num(it.cantidad) * num(it.valor) * Ci;
      if (tipo === 'peso') q *= num(it.peso_kg);
      if (tipo === 'produccion') q *= num(it.largo) * num(it.ancho);
      if (tipo === 'almacenamiento') q *= num(it.largo) * num(it.ancho) * num(it.alto);

      total[tipo] += q;
      detalle.push({ n: n, tipo: tipo, descripcion: it.descripcion, unidad: def.unidad, Mcal: q, completo: true });
    });

    var suma = total.peso + total.produccion + total.almacenamiento;
    var Qp = (A > 0 && Ra !== null) ? suma / A * Ra : null;
    var nv = Qp === null ? null : NIVELES.filter(function (x) { return Qp <= x.hasta; })[0];

    return {
      codigo: area.codigo, nombre: area.nombre,
      superficie_m2: A, Ra: Ra,
      energia_Mcal: { peso: total.peso, produccion: total.produccion, almacenamiento: total.almacenamiento, total: suma },
      Qp_Mcal_m2: Qp,
      Qp_MJ_m2: Qp === null ? null : Qp * MCAL_A_MJ,
      nivel: nv ? nv.nivel : null,
      riesgo: nv ? nv.riesgo : null,
      detalle: detalle,
      errores: errores,   // datos faltantes: mostrar en rojo y no dar el informe por cerrado
      avisos: avisos
    };
  }

  var api = { calcularCargaFuego: calcularCargaFuego, TIPOS: TIPOS, CI: CI, RA: RA, NIVELES: NIVELES };
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  else global.CargaFuego = api;
})(typeof window !== 'undefined' ? window : this);
