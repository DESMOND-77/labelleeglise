/* ========================================================
   La Belle Église Intenationale Franceville - app.js (léger)
   Graphiques Chart.js, carrousel, confirmations.
   ======================================================== */

(function () {
  "use strict";

  var charts = window.__LBEGF_CHARTS__ || null;
  var registered = {};

  function makeChart(id, config) {
    var el = document.getElementById(id);
    if (!el) return null;
    if (registered[id]) { registered[id].destroy(); delete registered[id]; }
    // Mêmes police et couleur de texte que le reste de l'application
    Chart.defaults.font.family = "'DM Sans', sans-serif";
    Chart.defaults.color = "#5B6472";
    var c = new Chart(el, config);
    registered[id] = c;
    return c;
  }

  function initCharts() {
    if (!charts) return;

    // Barre de comparaison des pôles (accueil)
    if (charts.bar) {
      makeChart("barChart", {
        type: "bar",
        data: {
          labels: charts.bar.labels,
          datasets: [{
            label: "Membres",
            data: charts.bar.data,
            backgroundColor: charts.bar.colors,
            borderRadius: 8,
            maxBarThickness: 38
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { display: false },
            title: { display: true, text: "Répartition des membres par pôle", align: "start", font: { size: 13 }, color: "#5B6472", padding: { bottom: 14 } }
          },
          scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
      });
    }

    // Mini-graphes d'évolution (accueil)
    if (charts.mini) {
      charts.mini.forEach(function (m) {
        makeChart(m.id, {
          type: "line",
          data: {
            labels: m.labels,
            datasets: [{
              data: m.data,
              borderColor: m.color,
              backgroundColor: m.color + "26",
              tension: 0.4,
              fill: true,
              pointRadius: 3,
              pointBackgroundColor: m.color
            }]
          },
          options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
              y: { beginAtZero: true, ticks: { precision: 0, font: { size: 9 } } },
              x: { ticks: { font: { size: 9 } } }
            }
          }
        });
      });
    }

if (charts.accueilAnalytics) {
  var a = charts.accueilAnalytics;
  makeChart("accueilInscriptionChart", {
    type: "line",
    data: { labels: a.labels, datasets: [{ label: "Inscriptions", data: a.inscriptions, borderColor: "#2B3A67", backgroundColor: "#2B3A6726", fill: true, tension: 0.35 }] },
    options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Évolution des inscriptions" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilCumulativeChart", {
    type: "line",
    data: { labels: a.labels, datasets: [{ label: "Comptes cumulés", data: a.cumulative, borderColor: "#C9A84C", backgroundColor: "#C9A84C26", fill: true, tension: 0.35 }] },
    options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Croissance cumulée" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilRoleChart", {
    type: "bar",
    data: { labels: a.roleLabels, datasets: [{ label: "Comptes", data: a.roleData, backgroundColor: "#2B3A67", borderRadius: 6 }] },
    options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Répartition par rôle" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilStatusChart", {
    type: "doughnut",
    data: { labels: a.statusLabels, datasets: [{ data: a.statusData, backgroundColor: ["#C9A84C", "#5E8C4A", "#B4533C"], borderWidth: 0 }] },
    options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Statut de compte" } } }
  });
  makeChart("accueilBacentaChart", {
    type: "bar",
    data: { labels: a.bacentaLabels, datasets: [{ label: "Membres", data: a.bacentaData, backgroundColor: "#C9A84C", borderRadius: 6 }] },
    options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Effectifs par Bacenta" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilCentreChart", {
    type: "bar",
    data: { labels: a.centreLabels, datasets: [{ label: "Membres", data: a.centreData, backgroundColor: "#2B3A67", borderRadius: 6 }] },
    options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Effectifs par Centre" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilActivationChart", {
    type: "bar",
    data: {
      labels: ["Vérifié + actif", "Vérifié + inactif", "Non vérifié + actif", "Non vérifié + inactif"],
      datasets: [{ label: "Comptes", data: a.activationData, backgroundColor: ["#5E8C4A", "#C9A84C", "#2B3A67", "#B4533C"], borderRadius: 6 }]
    },
    options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Activation / vérification" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilSexChart", {
    type: "doughnut",
    data: { labels: a.sexLabels, datasets: [{ data: a.sexData, backgroundColor: ["#2B3A67", "#C9A84C", "#E7E0D1"], borderWidth: 0 }] },
    options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Répartition par sexe" } } }
  });
  makeChart("accueilAgeChart", {
    type: "bar",
    data: { labels: a.ageLabels, datasets: [{ label: "Comptes", data: a.ageData, backgroundColor: "#5E8C4A", borderRadius: 6 }] },
    options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Tranches d'âge" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  makeChart("accueilActivityChart", {
    type: "bar",
    data: { labels: a.activityLabels, datasets: [{ label: "Comptes", data: a.activityData, backgroundColor: "#2B3A67", borderRadius: 6 }] },
    options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Activité de connexion" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
}

// Finances : Bacentas vs Centres
    if (charts.finance) {
      makeChart("financeChart", {
        type: "bar",
        data: {
          labels: ["Bacentas", "Centres"],
          datasets: [{
            data: [charts.finance.bacentas, charts.finance.centres],
            backgroundColor: ["#C9A84C", "#2B3A67"],
            borderRadius: 8,
            maxBarThickness: 70
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { display: false },
            title: { display: true, text: "Cumul des offrandes " + charts.finance.year, align: "start", font: { size: 13 }, color: "#5B6472", padding: { bottom: 14 } }
          },
          scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return Number(v).toLocaleString("fr-FR"); } } } }
        }
      });
    }

    if (charts.financeAnalytics) {
      var fa = charts.financeAnalytics;
      var financeColors = ["#C9A84C", "#2B3A67"];
      var moneyTick = function (v) { return Number(v).toLocaleString("fr-FR"); };

      makeChart("financeMonthlyChart", {
        type: "bar",
        data: {
          labels: fa.monthlyLabels,
          datasets: [{ label: "Offrandes", data: fa.monthlyData, backgroundColor: "#2B3A67", borderRadius: 6 }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { display: false },
            title: { display: true, text: "Évolution mensuelle - " + fa.periodLabel, align: "start", font: { size: 13 } }
          },
          scales: { y: { beginAtZero: true, ticks: { callback: moneyTick } } }
        }
      });

      makeChart("financeCumulativeChart", {
        type: "line",
        data: {
          labels: fa.monthlyLabels,
          datasets: [{
            label: "Cumul",
            data: fa.cumulativeData,
            borderColor: "#C9A84C",
            backgroundColor: "#C9A84C26",
            fill: true,
            tension: 0.35,
            pointRadius: 3
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { display: false },
            title: { display: true, text: "Offrandes cumulées - " + fa.periodLabel, align: "start", font: { size: 13 } }
          },
          scales: { y: { beginAtZero: true, ticks: { callback: moneyTick } } }
        }
      });

      makeChart("financeScopeChart", {
        type: "doughnut",
        data: {
          labels: fa.scopeLabels,
          datasets: [{ data: fa.scopeData, backgroundColor: financeColors, borderWidth: 0 }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { position: "bottom" },
            title: { display: true, text: "Répartition Centres / Bacentas - " + fa.periodLabel, align: "start", font: { size: 13 } }
          }
        }
      });

      makeChart("financeCentreChart", {
        type: "bar",
        data: {
          labels: fa.centreLabels,
          datasets: [
            { label: "Somme", data: fa.centreMetrics.map(function (m) { return m.sum; }), backgroundColor: "#2B3A67", borderRadius: 4 },
            { label: "Moyenne", data: fa.centreMetrics.map(function (m) { return m.avg; }), backgroundColor: "#5E8C4A", borderRadius: 4 },
            { label: "Min", data: fa.centreMetrics.map(function (m) { return m.min; }), backgroundColor: "#C9A84C", borderRadius: 4 },
            { label: "Max", data: fa.centreMetrics.map(function (m) { return m.max; }), backgroundColor: "#B4533C", borderRadius: 4 }
          ]
        },
        options: {
          indexAxis: "y",
          responsive: true,
          plugins: {
            legend: { position: "bottom" },
            title: { display: true, text: "Offrandes par Centre", align: "start", font: { size: 13 } }
          },
          scales: { x: { beginAtZero: true, ticks: { callback: moneyTick } } }
        }
      });

      makeChart("financeBacentaChart", {
        type: "bar",
        data: {
          labels: fa.bacentaLabels,
          datasets: [
            { label: "Somme", data: fa.bacentaMetrics.map(function (m) { return m.sum; }), backgroundColor: "#C9A84C", borderRadius: 4 },
            { label: "Moyenne", data: fa.bacentaMetrics.map(function (m) { return m.avg; }), backgroundColor: "#5E8C4A", borderRadius: 4 },
            { label: "Min", data: fa.bacentaMetrics.map(function (m) { return m.min; }), backgroundColor: "#2B3A67", borderRadius: 4 },
            { label: "Max", data: fa.bacentaMetrics.map(function (m) { return m.max; }), backgroundColor: "#B4533C", borderRadius: 4 }
          ]
        },
        options: {
          indexAxis: "y",
          responsive: true,
          plugins: {
            legend: { position: "bottom" },
            title: { display: true, text: "Offrandes par Bacenta", align: "start", font: { size: 13 } }
          },
          scales: { x: { beginAtZero: true, ticks: { callback: moneyTick } } }
        }
      });
    }

    if (charts.assiduite) {
      var a = charts.assiduite;
      makeChart("assiduiteStatusChart", {
        type: "bar",
        data: {
          labels: a.labels,
          datasets: [
            { label: "Présents", data: a.status.present, backgroundColor: "#5E8C4A", borderRadius: 4 },
            { label: "Absents", data: a.status.absent, backgroundColor: "#B4533C", borderRadius: 4 },
            { label: "Excusés", data: a.status.excuse, backgroundColor: "#C9A84C", borderRadius: 4 }
          ]
        },
        options: {
          responsive: true,
          plugins: { legend: { position: "bottom" }, title: { display: true, text: "Évolution des présences" } },
          scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } }
        }
      });
      makeChart("assiduiteRateChart", {
        type: "line",
        data: {
          labels: a.labels,
          datasets: [{ label: "Taux de présence", data: a.rates, borderColor: "#2B3A67", backgroundColor: "#2B3A6726", fill: true, tension: 0.35 }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false }, title: { display: true, text: "Taux de présence" } },
          scales: { y: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } } }
        }
      });
      makeChart("assiduiteDistributionChart", {
        type: "doughnut",
        data: {
          labels: ["Présents", "Absents", "Excusés"],
          datasets: [{ data: a.counts, backgroundColor: ["#5E8C4A", "#B4533C", "#C9A84C"], borderWidth: 0 }]
        },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Répartition des statuts" } } }
      });
      makeChart("assiduiteRankingChart", {
        type: "bar",
        data: {
          labels: a.rankingLabels,
          datasets: [{ label: "Taux de présence (%)", data: a.rankingRates, backgroundColor: "#2B3A67", borderRadius: 6 }]
        },
        options: {
          indexAxis: "y",
          responsive: true,
          plugins: { legend: { display: false }, title: { display: true, text: "Classement d'assiduité" } },
          scales: { x: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } } }
        }
      });
    }

    if (charts.rapportJourAnalytics) {
      var j = charts.rapportJourAnalytics;
      var moneyTick = function (v) { return Number(v).toLocaleString("fr-FR"); };
      makeChart("rapportJourPresentsChart", {
        type: "line",
        data: { labels: j.labels, datasets: [{ label: "Présents", data: j.presents, borderColor: "#2B3A67", backgroundColor: "#2B3A6726", fill: true, tension: 0.35 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Évolution des présents" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("rapportJourCompositionChart", {
        type: "bar",
        data: {
          labels: j.labels,
          datasets: [
            { label: "Adultes", data: j.adultes, backgroundColor: "#2B3A67", borderRadius: 4 },
            { label: "Enfants", data: j.enfants, backgroundColor: "#C9A84C", borderRadius: 4 }
          ]
        },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Composition adultes / enfants" } }, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("rapportJourAnciensChart", {
        type: "bar",
        data: {
          labels: j.labels,
          datasets: [
            { label: "Anciens", data: j.anciens, backgroundColor: "#5E8C4A", borderRadius: 4 },
            { label: "Nouveaux", data: j.nouveaux, backgroundColor: "#B4533C", borderRadius: 4 }
          ]
        },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Composition anciens / nouveaux" } }, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("rapportJourNouveauxChart", {
        type: "bar",
        data: { labels: j.labels, datasets: [{ label: "Nouveaux venus", data: j.nouveaux, backgroundColor: "#B4533C", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Évolution des nouveaux venus" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      function structureChart(id, data, title) {
        makeChart(id, {
          type: "bar",
          data: {
            labels: data.labels,
            datasets: [
              { label: "Somme", data: data.sum, backgroundColor: "#2B3A67", borderRadius: 4 },
              { label: "Moyenne", data: data.avg, backgroundColor: "#5E8C4A", borderRadius: 4 },
              { label: "Min", data: data.min, backgroundColor: "#C9A84C", borderRadius: 4 },
              { label: "Max", data: data.max, backgroundColor: "#B4533C", borderRadius: 4 }
            ]
          },
          options: { indexAxis: "y", responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: title } }, scales: { x: { beginAtZero: true, ticks: { callback: moneyTick } } } }
        });
      }
      structureChart("rapportJourCentreChart", j.centres, "Fréquentation par Centre");
      structureChart("rapportJourBacentaChart", j.bacentas, "Fréquentation par Bacenta");
    }

    if (charts.nouveauMembreAnalytics) {
      var n = charts.nouveauMembreAnalytics;
      Array.prototype.forEach.call(document.querySelectorAll("#nouveauMembreFunnelChart .nouveau-funnel-step"), function (step, index) {
        var pct = Number(n.funnelPercent[index] || 0);
        var bar = step.querySelector(".nouveau-funnel-bar");
        if (bar) bar.style.width = Math.max(8, pct) + "%";
      });
      makeChart("nouveauMembreStatusChart", {
        type: "doughnut",
        data: {
          labels: n.statusLabels,
          datasets: [{ data: n.statusData, backgroundColor: ["#2B3A67", "#2F7F79", "#C9A84C", "#5E8C4A"], borderWidth: 0 }]
        },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Répartition actuelle par statut" } } }
      });
      makeChart("nouveauMembreConversionChart", {
        type: "bar",
        data: {
          labels: n.conversionLabels,
          datasets: [{ label: "Taux de conversion (%)", data: n.conversionRates, backgroundColor: "#5E8C4A", borderRadius: 6 }]
        },
        options: {
          indexAxis: "y",
          responsive: true,
          plugins: { legend: { display: false }, title: { display: true, text: "Taux de conversion par responsable" } },
          scales: { x: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } } }
        }
      });
      makeChart("nouveauMembreFirstVisitsChart", {
        type: "line",
        data: { labels: n.firstVisitsLabels, datasets: [{ label: "Premières visites", data: n.firstVisitsData, borderColor: "#2B3A67", backgroundColor: "#2B3A6726", fill: true, tension: .35 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Évolution des premières visites" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreIntegrationsChart", {
        type: "line",
        data: { labels: n.integrationLabels, datasets: [{ label: "Intégrations", data: n.integrationData, borderColor: "#5E8C4A", backgroundColor: "#5E8C4A26", fill: true, tension: .35 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Évolution des intégrations" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreFlowChart", {
        type: "bar",
        data: { labels: n.firstVisitsLabels, datasets: [
          { label: "Premières visites", data: n.firstVisitsData, backgroundColor: "#2B3A67", borderRadius: 4 },
          { label: "Intégrations", data: n.integrationData, backgroundColor: "#5E8C4A", borderRadius: 4 }
        ] },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Entrées vs intégrations" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreDelayChart", {
        type: "bar",
        data: { labels: n.delayLabels, datasets: [{ label: "Nouveaux membres", data: n.delayData, backgroundColor: "#C9A84C", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Délai d'intégration" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreWorkloadChart", {
        type: "bar",
        data: {
          labels: n.workloadLabels,
          datasets: [
            { label: "Nouveau", data: n.workload.nouveau, backgroundColor: "#2B3A67", borderRadius: 4 },
            { label: "En suivi", data: n.workload.en_suivi, backgroundColor: "#2F7F79", borderRadius: 4 },
            { label: "Prêt", data: n.workload.pret_integration, backgroundColor: "#C9A84C", borderRadius: 4 },
            { label: "Intégré", data: n.workload.integre, backgroundColor: "#5E8C4A", borderRadius: 4 }
          ]
        },
        options: { indexAxis: "y", responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Charge par responsable" } }, scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }, y: { stacked: true } } }
      });
      makeChart("nouveauMembreAssignedChart", {
        type: "doughnut",
        data: { labels: n.assigned.labels, datasets: [{ data: n.assigned.data, backgroundColor: ["#2B3A67", "#C9A84C"], borderWidth: 0 }] },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Attribué / non attribué" } } }
      });
      makeChart("nouveauMembreIntegratorsChart", {
        type: "bar",
        data: { labels: n.integrators.labels, datasets: [{ label: "Intégrations", data: n.integrators.data, backgroundColor: "#5E8C4A", borderRadius: 6 }] },
        options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Top intégrateurs" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreAttributionsChart", {
        type: "line",
        data: { labels: n.attributionLabels, datasets: [{ label: "Réattributions", data: n.attributionData, borderColor: "#C9A84C", backgroundColor: "#C9A84C26", fill: true, tension: .35 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Historique des réattributions" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreReattributionChart", {
        type: "bar",
        data: { labels: n.reattributionDistribution.labels, datasets: [{ label: "Fiches", data: n.reattributionDistribution.data, backgroundColor: "#2B3A67", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Nb de réattributions par fiche" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("nouveauMembreOriginsChart", {
        type: "bar",
        data: { labels: n.origins.labels, datasets: [{ label: "Nouveaux membres", data: n.origins.data, backgroundColor: "#2F7F79", borderRadius: 6 }] },
        options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Origine par parrain" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    }

    if (charts.centreHealth) {
      var h = charts.centreHealth;
      makeChart("centreHealthRadarChart", {
        type: "radar",
        data: {
          labels: h.labels,
          datasets: [
            { label: h.selectedLabel, data: h.selected, borderColor: "#2B3A67", backgroundColor: "#2B3A6730", pointBackgroundColor: "#2B3A67" },
            { label: "Moyenne tous centres", data: h.average, borderColor: "#C9A84C", backgroundColor: "#C9A84C20", pointBackgroundColor: "#C9A84C" }
          ]
        },
        options: {
          responsive: true,
          plugins: { legend: { position: "bottom" }, title: { display: true, text: "Scorecard de santé par Centre" } },
          scales: { r: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } } }
        }
      });
    }

    if (charts.userAnalytics) {
      var u = charts.userAnalytics;
      makeChart("userInscriptionChart", {
        type: "line",
        data: { labels: u.labels, datasets: [{ label: "Inscriptions", data: u.inscriptions, borderColor: "#2B3A67", backgroundColor: "#2B3A6726", fill: true, tension: 0.35 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Évolution des inscriptions" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userCumulativeChart", {
        type: "line",
        data: { labels: u.labels, datasets: [{ label: "Comptes cumulés", data: u.cumulative, borderColor: "#C9A84C", backgroundColor: "#C9A84C26", fill: true, tension: 0.35 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Croissance cumulée" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userRoleChart", {
        type: "bar",
        data: { labels: u.roleLabels, datasets: [{ label: "Comptes", data: u.roleData, backgroundColor: "#2B3A67", borderRadius: 6 }] },
        options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Répartition par rôle" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userStatusChart", {
        type: "doughnut",
        data: { labels: u.statusLabels, datasets: [{ data: u.statusData, backgroundColor: ["#C9A84C", "#5E8C4A", "#B4533C"], borderWidth: 0 }] },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Répartition par statut de compte" } } }
      });
      makeChart("userActivationChart", {
        type: "bar",
        data: {
          labels: ["Vérifié + actif", "Vérifié + inactif", "Non vérifié + actif", "Non vérifié + inactif"],
          datasets: [{ label: "Comptes", data: u.activationData, backgroundColor: ["#5E8C4A", "#C9A84C", "#2B3A67", "#B4533C"], borderRadius: 6 }]
        },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Activation et vérification email" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userVerificationDelayChart", {
        type: "bar",
        data: { labels: u.delayLabels, datasets: [{ label: "Comptes", data: u.delayData, backgroundColor: "#2B3A67", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Délai de vérification email" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userSexChart", {
        type: "doughnut",
        data: { labels: u.sexLabels, datasets: [{ data: u.sexData, backgroundColor: ["#2B3A67", "#C9A84C", "#E7E0D1"], borderWidth: 0 }] },
        options: { responsive: true, plugins: { legend: { position: "bottom" }, title: { display: true, text: "Répartition par sexe" } } }
      });
      makeChart("userAgeChart", {
        type: "bar",
        data: { labels: u.ageLabels, datasets: [{ label: "Comptes", data: u.ageData, backgroundColor: "#5E8C4A", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Tranches d'âge" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userQuartierChart", {
        type: "bar",
        data: { labels: u.quartierLabels, datasets: [{ label: "Comptes", data: u.quartierData, backgroundColor: "#C9A84C", borderRadius: 6 }] },
        options: { indexAxis: "y", responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Répartition par quartier" } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
      makeChart("userLoginHistoryChart", {
        type: "bar",
        data: { labels: u.loginLabels, datasets: [{ label: "Dernières connexions", data: u.loginData, backgroundColor: "#2B3A67", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false }, title: { display: true, text: "Historique des dernières connexions" } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
      });
    }

    if (charts.userStructure) {
      var s = charts.userStructure;
      function structureBar(id, labels, data, title) {
        makeChart(id, {
          type: "bar",
          data: { labels: labels, datasets: [{ label: "Membres", data: data, backgroundColor: "#2B3A67", borderRadius: 6 }] },
          options: {
            indexAxis: "y",
            responsive: true,
            plugins: { legend: { display: false }, title: { display: true, text: title } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
          }
        });
      }
      structureBar("userBacentaStructureChart", s.bacentaLabels, s.bacentaData, "Effectifs par Bacenta");
      structureBar("userCentreStructureChart", s.centreLabels, s.centreData, "Effectifs par Centre");
      structureBar("userBasontaStructureChart", s.basontaLabels, s.basontaData, "Effectifs par Basonta");
    }

    // Suivi hebdomadaire : % de réalisation par semaine
    if (charts.suivi) {
      makeChart("suiviChart", {
        type: "line",
        data: {
          labels: charts.suivi.map(function (s) { return s.week; }),
          datasets: [{
label: "% réalisation",
            data: charts.suivi.map(function (s) { return s.pct; }),
            borderColor: "#2B3A67",
            backgroundColor: "#2B3A6726",
            tension: 0.4,
            fill: true,
            pointRadius: 3,
            pointBackgroundColor: "#2B3A67"
          }]
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } } }
        }
      });
    }

    // Suivi des Rapports du Jour : tableau de bord
    if (charts.rapport) {
      var r = charts.rapport;
      var brand = "#141A2E", brass = "#C9A84C", ok = "#22C55E", warn = "#F59E0B", danger = "#EF4444", muted = "#E7E0D1";

      if (r.evolution) {
        makeChart("rapportEvolutionChart", {
          type: "bar",
          data: {
            labels: r.evolution.labels,
            datasets: [
              { label: "Échéances attendues", data: r.evolution.attendus, backgroundColor: muted, borderRadius: 6 },
              { label: "Rapports soumis", data: r.evolution.soumis, backgroundColor: brand, borderRadius: 6 }
            ]
          },
          options: {
            responsive: true,
            plugins: { legend: { position: "bottom" } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
          }
        });
      }

      if (r.structure) {
        makeChart("rapportStructureChart", {
          type: "bar",
          data: {
            labels: r.structure.labels,
            datasets: [
              { label: "Attendus", data: r.structure.attendus, backgroundColor: muted, borderRadius: 6 },
              { label: "Soumis", data: r.structure.soumis, backgroundColor: brass, borderRadius: 6 }
            ]
          },
          options: {
            indexAxis: "y",
            responsive: true,
            plugins: { legend: { position: "bottom" } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
          }
        });
      }

      if (r.status) {
        makeChart("rapportStatusChart", {
          type: "doughnut",
          data: {
            labels: r.status.labels,
            datasets: [{
              data: r.status.data,
              backgroundColor: [muted, warn, danger, ok, "#F5C04B", "#A8A29E"]
            }]
          },
          options: { responsive: true, plugins: { legend: { position: "bottom" } } }
        });
      }

      if (r.status_evolution) {
        var statusLabels = {
          pending: "À venir", due: "À remplir", overdue: "En retard",
          filled_on_time: "Remplis à temps", filled_late: "Remplis en retard",
          cancelled: "Annulés"
        };
        var statusColors = {
          pending: muted, due: warn, overdue: danger, filled_on_time: ok,
          filled_late: "#F5C04B", cancelled: "#A8A29E"
        };
        var statusDatasets = [];
        Object.keys(statusLabels).forEach(function (status) {
          statusDatasets.push({
            label: statusLabels[status],
            data: r.status_evolution.datasets[status],
            backgroundColor: statusColors[status],
            borderRadius: 3
          });
        });
        makeChart("rapportStatusEvolutionChart", {
          type: "bar",
          data: { labels: r.status_evolution.labels, datasets: statusDatasets },
          options: {
            responsive: true,
            plugins: { legend: { position: "bottom" } },
            scales: {
              x: { stacked: true },
              y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
            }
          }
        });
      }

      if (r.centre_overdue) {
        makeChart("rapportCentreOverdueChart", {
          type: "bar",
          data: {
            labels: r.centre_overdue.labels,
            datasets: [{ label: "Taux de retard (%)", data: r.centre_overdue.data, backgroundColor: danger, borderRadius: 6 }]
          },
          options: {
            indexAxis: "y",
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } } }
          }
        });
      }

      if (r.bacenta_status) {
        var bacentaDatasets = [];
        Object.keys(statusLabels).forEach(function (status) {
          bacentaDatasets.push({
            label: statusLabels[status],
            data: r.bacenta_status.datasets[status],
            backgroundColor: statusColors[status],
            borderRadius: 3
          });
        });
        makeChart("rapportBacentaStatusChart", {
          type: "bar",
          data: { labels: r.bacenta_status.labels, datasets: bacentaDatasets },
          options: {
            indexAxis: "y",
            responsive: true,
            plugins: { legend: { position: "bottom" } },
            scales: {
              x: { stacked: true, beginAtZero: true, max: 100, ticks: { callback: function (v) { return v + "%"; } } },
              y: { stacked: true }
            }
          }
        });
      }

      function gaugeChart(id, rate, color) {
        var isNull = rate === null || rate === undefined;
        var value = isNull ? 0 : Math.max(0, Math.min(100, Number(rate)));
        var canvas = document.getElementById(id);
        var label = canvas && canvas.parentElement ? canvas.parentElement.querySelector(".suivi-kpi-gauge-label") : null;
        if (label) {
          label.textContent = isNull ? "Non évalué" : Number(rate).toFixed(1).replace(".", ",") + " %";
        }
        makeChart(id, {
          type: "doughnut",
          data: {
            labels: ["Réalisé", "Reste"],
            datasets: [{ data: isNull ? [0, 100] : [value, 100 - value], backgroundColor: [color, muted], borderWidth: 0 }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            aspectRatio: 2,
            rotation: 270,
            circumference: 180,
            cutout: "72%",
            plugins: { legend: { display: false }, tooltip: { enabled: false } }
          }
        });
      }
      if (r.completion_gauge) gaugeChart("rapportCompletionGauge", r.completion_gauge.rate, brand);
      if (r.punctuality_gauge) gaugeChart("rapportPunctualityGauge", r.punctuality_gauge.rate, ok);
    }

    // Fiche profil : présence (donut)
    if (charts.doughnut) {
      makeChart("profileChart", {
        type: "doughnut",
        data: {
          labels: ["Présent", "Absent", "Non renseigné"],
          datasets: [{
data: [charts.doughnut.present, charts.doughnut.absent, charts.doughnut.none],
            backgroundColor: ["#5E8C4A", "#B4533C", "#E7E0D1"]
          }]
        },
        options: { responsive: true, plugins: { legend: { position: "bottom" } } }
      });
    }
  }

  /* ---------------- Carrousel (accueil) ---------------- */

  var carouselTimer = null;
  var carouselIndex = 0;

  function initCarousel() {
    var track = document.getElementById("carouselTrack");
    if (!track) return;
    clearInterval(carouselTimer);
    carouselIndex = 0;

    var dots = Array.prototype.slice.call(document.querySelectorAll("#carouselDots span"));
    var total = track.children.length;
    if (total <= 1) return;

    function show(i) {
      carouselIndex = (i + total) % total;
      track.style.transform = "translateX(-" + (carouselIndex * 100) + "%)";
      dots.forEach(function (d, idx) { d.classList.toggle("active", idx === carouselIndex); });
    }

    var prev = document.getElementById("carouselPrev");
    var next = document.getElementById("carouselNext");
    if (prev) prev.addEventListener("click", function () { show(carouselIndex - 1); });
    if (next) next.addEventListener("click", function () { show(carouselIndex + 1); });
    dots.forEach(function (d) {
      d.addEventListener("click", function () { show(parseInt(d.getAttribute("data-dot"), 10)); });
    });

    carouselTimer = setInterval(function () { show(carouselIndex + 1); }, 4500);
  }

  /* ---------------- Confirmations de suppression ---------------- */

  function initConfirms() {
    document.addEventListener("click", function (e) {
      var el = e.target.closest ? e.target.closest("[data-confirm]") : null;
      if (!el) return;
      var msg = el.getAttribute("data-confirm") || "Confirmer ?";
      if (!window.confirm(msg)) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  }

  function formCancelUrl() {
    var current = new URL(window.location.href);
    var page = current.searchParams.get("page") || "";

    if (page === "rapport") {
      var retour = current.searchParams.get("retour");
      var allowed = ["rapports", "rapport_suivi", "rapport_dashboard"];
      return "index.php?page=" + (allowed.indexOf(retour) !== -1 ? retour : "rapports");
    }
    if (page === "register") return "index.php?page=login";
    if (page === "login") return "index.php?page=eglise";
    if (page === "site_public" && current.searchParams.get("tab") === "centre") {
      current.searchParams.set("tab", "centres");
    }

    ["form", "id", "edit", "edit_rule", "edit_presence_rule", "error", "saved", "form_saved"].forEach(function (key) {
      current.searchParams.delete(key);
    });
    return current.pathname + current.search + current.hash;
  }

  function initFormActions() {
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
      var hasCancel = Array.prototype.some.call(form.querySelectorAll("a"), function (link) {
        return /^annuler\b/i.test(link.textContent.trim());
      });
      if (form.closest("td") || form.matches(".form-inline, .inline-form, .inline-add-form") || hasCancel) {
        return;
      }
      if (!form.querySelector('button:not([type]), button[type="submit"], input[type="submit"]')
          || !form.querySelector('input:not([type="hidden"]), select, textarea')) {
        return;
      }

      var cancel = document.createElement("a");
      cancel.className = "btn btn-outline";
      cancel.href = formCancelUrl();
      cancel.textContent = "Annuler";

      var actions = form.querySelector(".modal-actions, .form-actions");
      if (!actions) {
        actions = document.createElement("div");
        actions.className = "modal-actions";
        form.appendChild(actions);
      }
      actions.insertBefore(cancel, actions.firstChild);
    });
  }

  /* ---------------- Sélecteurs de date à envoi automatique ----------------
     <input type="date|month" data-autosubmit> envoie son formulaire (GET) quand la date est
     complète. Chrome émet `change` à chaque état intermédiaire valide pendant la frappe
     (jour « 1 » avant « 15 », année 0002 avant 2026) : un envoi immédiat recharge la page dès
     la première touche et efface la saisie. On attend donc la fin de la frappe au clavier ;
     un choix dans le calendrier (aucune touche juste avant) part tout de suite, Entrée aussi. */

  var AUTOSUBMIT_DELAY = 700; // ms sans frappe avant envoi
  var KEYBOARD_WINDOW = 1500; // ms : un `change` plus récent qu'une touche vient du clavier

  function initDateAutoSubmit() {
    var timer = null;
    var lastKeyAt = 0;

    function target(e) {
      var el = e.target;
      return el && el.matches && el.matches("input[data-autosubmit]") ? el : null;
    }

    // Saisie effacée ou partielle : Chrome renvoie "" ; année en cours de frappe : 0002, 0020, 0202 ;
    // année à 5-6 chiffres (Chrome en accepte jusqu'à 6) : faute de frappe, pas une date à envoyer.
    function isComplete(el) {
      var m = /^(\d{4})-\d{2}(-\d{2})?$/.exec(el.value);
      return m !== null && parseInt(m[1], 10) >= 1900;
    }

    function send(el) {
      timer = null;
      if (!el.form || !isComplete(el) || el.value === el.defaultValue) return;
      // requestSubmit() applique min/max : une date hors bornes affiche l'erreur au lieu de partir.
      if (typeof el.form.requestSubmit === "function") el.form.requestSubmit();
      else el.form.submit();
    }

    function onValueChange(e) {
      var el = target(e);
      if (!el) return;
      clearTimeout(timer);
      if (!isComplete(el)) return;
      if (Date.now() - lastKeyAt > KEYBOARD_WINDOW) {
        send(el);
        return;
      }
      timer = setTimeout(function () { send(el); }, AUTOSUBMIT_DELAY);
    }

    document.addEventListener("keydown", function (e) {
      var el = target(e);
      if (!el) return;
      lastKeyAt = Date.now();
      if (e.key === "Enter") {
        e.preventDefault();
        clearTimeout(timer);
        send(el);
      }
    });
    document.addEventListener("input", onValueChange);
    document.addEventListener("change", onValueChange);
  }

  /* ---------------- Année à 4 chiffres ----------------
     Chrome accepte jusqu'à 6 chiffres dans le segment « année » des champs date : une touche de
     trop (« 20261-10-15 ») passe la validation native, puis l'INSERT MySQL échoue (erreur 500) et
     la saisie est perdue. On bloque l'envoi du formulaire avec un message clair. */

  function initDateYearGuard() {
    document.addEventListener("input", function (e) {
      var el = e.target;
      if (!el || !el.matches || !el.matches('input[type="date"], input[type="datetime-local"], input[type="month"]')) return;
      el.setCustomValidity(/^\d{5,}-/.test(el.value) ? "L'année doit comporter 4 chiffres." : "");
    });
  }

  function initBusBalance() {
    var select = document.getElementById("busCentreSelect");
    var amount = document.getElementById("busAmount");
    var hint = document.querySelector("[data-bus-balance]");
    if (!select || !amount || !hint) return;
    var balances = {};
    try { balances = JSON.parse(select.getAttribute("data-bus-balances") || "{}"); } catch (e) { return; }
    function update() {
      var balance = Number(balances[select.value] || 0);
      amount.max = String(balance);
      hint.innerHTML = "Solde disponible : <strong>" + balance.toLocaleString("fr-FR") + " FCFA</strong>";
    }
    select.addEventListener("change", update);
    update();
  }

/* ---------------- Menu mobile ---------------- */

  function initMenuToggle() {
    var toggle = document.getElementById("menuToggle");
    var sidebar = document.getElementById("appSidebar");
    if (!toggle || !sidebar) return;
    toggle.addEventListener("click", function () {
      sidebar.classList.remove("collapsed");
      sidebar.classList.toggle("open");
    });
    document.addEventListener("click", function (e) {
      if (sidebar.classList.contains("open") &&
          !sidebar.contains(e.target) && e.target.id !== "menuToggle") {
        sidebar.classList.remove("open");
      }
    });
  }

  /* ---------------- Groupes de navigation repliables (domaines) ---------------- */
  // État mémorisé en localStorage (lbegf_nav_groups : { id: true|false }, true = déplié).
  // Le groupe contenant la page active reste toujours déplié.

  function initNavGroups() {
    var groups = document.querySelectorAll(".nav-group");
    if (!groups.length) return;

    var KEY = "lbegf_nav_groups";
    var saved = {};
    try {
      saved = JSON.parse(localStorage.getItem(KEY) || "{}") || {};
    } catch (e) {
      saved = {};
    }

    groups.forEach(function (group) {
      var toggle = group.querySelector(".nav-group-toggle");
      if (!toggle) return;
      var id = group.getAttribute("data-group") || "";
      var hasActive = group.classList.contains("has-active");
      // Défaut : déplié ; l'utilisateur peut replier, sauf si la page active s'y trouve.
      var expanded = hasActive || saved[id] !== false;
      group.classList.toggle("is-collapsed", !expanded);
      toggle.setAttribute("aria-expanded", expanded ? "true" : "false");

      toggle.addEventListener("click", function () {
        var collapsed = group.classList.toggle("is-collapsed");
        var nowExpanded = !collapsed;
        toggle.setAttribute("aria-expanded", nowExpanded ? "true" : "false");
        saved[id] = nowExpanded;
        try {
          localStorage.setItem(KEY, JSON.stringify(saved));
        } catch (e) { /* stockage indisponible : l'état n'est pas persisté */ }
      });
    });
  }

  /* ---------------- Repli de la sidebar (desktop) ---------------- */

  function initSidebarCollapse() {
    var btn = document.getElementById("sidebarCollapse");
    var sidebar = document.getElementById("appSidebar");
    if (!btn || !sidebar) return;

    // Restaure l'état mémorisé.
    if (localStorage.getItem("lbegf_sidebar") === "collapsed") {
      sidebar.classList.add("collapsed");
      btn.querySelector("i").className = "fa-solid fa-chevron-right";
    }

    btn.addEventListener("click", function () {
      var collapsed = sidebar.classList.toggle("collapsed");
      btn.querySelector("i").className = collapsed
        ? "fa-solid fa-chevron-right"
        : "fa-solid fa-chevron-left";
      localStorage.setItem("lbegf_sidebar", collapsed ? "collapsed" : "expanded");
    });
  }

  /* ---------------- Position de scroll du menu (persiste entre pages) ---------------- */
  // Application multi-pages (chaque clic recharge la page) : le navigateur
  // ne mémorise pas nativement le scroll d'un conteneur interne comme
  // .side-nav (contrairement au scroll de la fenêtre). Sans ce correctif,
  // atteindre un onglet bas de liste ramène le menu tout en haut à chaque
  // clic. On restaure donc la position juste avant l'affichage, et on
  // enregistre en continu pendant le scroll.

  function initSidebarScrollRestore() {
    var nav = document.querySelector(".side-nav");
    if (!nav) return;
    var KEY = "lbegf_sidebar_scroll";

    var saved = sessionStorage.getItem(KEY);
    if (saved !== null) {
      nav.scrollTop = parseInt(saved, 10) || 0;
    }

    nav.addEventListener("scroll", function () {
      sessionStorage.setItem(KEY, String(nav.scrollTop));
    }, { passive: true });
  }

  /* ---------------- Menu profil ---------------- */

  function initProfileMenu() {
    var menu = document.getElementById("profileMenu");
    var trigger = document.getElementById("profileTrigger");
    if (!menu || !trigger) return;

    trigger.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = menu.classList.toggle("open");
      trigger.setAttribute("aria-expanded", open ? "true" : "false");
    });

    document.addEventListener("click", function (e) {
      if (menu.classList.contains("open") && !menu.contains(e.target)) {
        menu.classList.remove("open");
        trigger.setAttribute("aria-expanded", "false");
      }
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && menu.classList.contains("open")) {
        menu.classList.remove("open");
        trigger.setAttribute("aria-expanded", "false");
        trigger.focus();
      }
    });
  }

  /* ---------------- Menu notifications ---------------- */

  function initNotifMenu() {
    var menu = document.getElementById("notifMenu");
    var trigger = document.getElementById("notifTrigger");
    if (!menu || !trigger) return;

    trigger.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = menu.classList.toggle("open");
      trigger.setAttribute("aria-expanded", open ? "true" : "false");
    });

    document.addEventListener("click", function (e) {
      if (menu.classList.contains("open") && !menu.contains(e.target)) {
        menu.classList.remove("open");
        trigger.setAttribute("aria-expanded", "false");
      }
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && menu.classList.contains("open")) {
        menu.classList.remove("open");
        trigger.setAttribute("aria-expanded", "false");
        trigger.focus();
      }
    });
  }

  /* ---------------- Démarrage ---------------- */

  // Écouteurs délégués sur `document` : enregistrés hors de la chaîne ci-dessous pour qu'un
  // échec de initCharts() (CDN Chart.js indisponible) n'empêche pas les sélecteurs de date.
  initDateAutoSubmit();
  initDateYearGuard();

  document.addEventListener("DOMContentLoaded", function () {
    initCharts();
    initCarousel();
    initConfirms();
    initFormActions();
    initBusBalance();
    initMenuToggle();
    initNavGroups();
    initSidebarCollapse();
    initSidebarScrollRestore();
    initProfileMenu();
    initNotifMenu();
  });
})();
