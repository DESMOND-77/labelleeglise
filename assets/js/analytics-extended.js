(function () {
  "use strict";
  var charts = window.__LBEGF_CHARTS__ || null;
  var registered = {};
  function makeChart(id, config) {
    var el=document.getElementById(id); if(!el)return null;
    if(registered[id]){registered[id].destroy();delete registered[id];}
    Chart.defaults.font.family="'DM Sans', sans-serif"; Chart.defaults.color="#5B6472";
    var c=new Chart(el,config); registered[id]=c; return c;
  }
  function autoSeries(value) {
    var labels=[],data=[];
    if(value && typeof value==="object" && Array.isArray(value.labels) && Array.isArray(value.data)){
      return {labels:value.labels,data:value.data};
    }
    if(Array.isArray(value)){
      value.forEach(function(row){
        if(row && typeof row==="object"){
          var label=row.label||row.nom||row.bucket||row.day||row.week||row.type||row.scope_type||row.annee||row.semaine||row.user_id||row.id;
          var numeric=null;
          Object.keys(row).forEach(function(k){if(numeric===null && typeof row[k]==="number")numeric=row[k];});
          if(numeric===null)Object.keys(row).forEach(function(k){if(numeric===null && row[k]!==null && row[k]!=="" && !isNaN(Number(row[k])))numeric=Number(row[k]);});
          labels.push(label===undefined?"":String(label)); data.push(numeric===null?0:numeric);
        }else{labels.push(String(labels.length+1));data.push(Number(row)||0);}
      });
    }else if(value && typeof value==="object"){
      Object.keys(value).forEach(function(k){
        var v=value[k], n=0;
        if(Array.isArray(v)) n=v.length;
        else if(typeof v==="number") n=v;
        else if(v&&typeof v==="object") n=Object.keys(v).length;
        else n=Number(v)||0;
        labels.push(k); data.push(n);
      });
    }
    return {labels:labels,data:data};
  }
  function autoChart(id,value,title){
    var s=autoSeries(value);
    makeChart(id,{type:"bar",data:{labels:s.labels,datasets:[{label:title||"Valeur",data:s.data,backgroundColor:"#2B3A67",borderRadius:6}]},options:{responsive:true,plugins:{legend:{display:false},title:{display:true,text:title||"Analyse"}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
  }
  if(!charts)return;
  if(charts.memberExtended) {
    autoChart("memberCompletenessChart",charts.memberExtended,"memberCompleteness");
    autoChart("memberParrainsChart",charts.memberExtended,"memberParrains");
    autoChart("memberAccueillantsChart",charts.memberExtended,"memberAccueillants");
    autoChart("memberReceptionsChart",charts.memberExtended,"memberReceptions");
    autoChart("memberBirthdaysUsersChart",charts.memberExtended,"memberBirthdaysUsers");
    autoChart("memberBirthdaysDedicatedChart",charts.memberExtended,"memberBirthdaysDedicated");
    autoChart("memberAnniversaryAgeChart",charts.memberExtended,"memberAnniversaryAge");
    autoChart("memberPendingEmailChart",charts.memberExtended,"memberPendingEmail");
    autoChart("memberBasontaDistributionChart",charts.memberExtended,"memberBasontaDistribution");
    autoChart("memberBasontasChart",charts.memberExtended,"memberBasontas");
    autoChart("memberResponsibilitiesChart",charts.memberExtended,"memberResponsibilities");
  }
  if(charts.presenceExtended) {
    autoChart("presenceByTypeChart",charts.presenceExtended,"presenceByType");
    autoChart("presenceCulteChart",charts.presenceExtended,"presenceCulte");
    autoChart("presenceBacentaChart",charts.presenceExtended,"presenceBacenta");
    autoChart("presenceBasontaChart",charts.presenceExtended,"presenceBasonta");
    autoChart("presenceCentreChart",charts.presenceExtended,"presenceCentre");
    autoChart("presenceEventChart",charts.presenceExtended,"presenceEvent");
    autoChart("presenceHeatmapChart",charts.presenceExtended,"presenceHeatmap");
    autoChart("presenceWeekdayChart",charts.presenceExtended,"presenceWeekday");
    autoChart("presenceFrequencyChart",charts.presenceExtended,"presenceFrequency");
    autoChart("presenceVeilleesChart",charts.presenceExtended,"presenceVeillees");
    autoChart("presenceVeilleesMembersChart",charts.presenceExtended,"presenceVeilleesMembers");
    autoChart("presenceFelicitationRulesChart",charts.presenceExtended,"presenceFelicitationRules");
    autoChart("presenceFelicitationEvolutionChart",charts.presenceExtended,"presenceFelicitationEvolution");
    autoChart("presenceFelicitationUnitsChart",charts.presenceExtended,"presenceFelicitationUnits");
  }
  if(charts.rapportJourExtended) {
    autoChart("rapportBornAgainChart",charts.rapportJourExtended,"rapportBornAgain");
    autoChart("rapportScopeChart",charts.rapportJourExtended,"rapportScope");
    autoChart("rapportSizeChart",charts.rapportJourExtended,"rapportSize");
    autoChart("rapportAuthorsChart",charts.rapportJourExtended,"rapportAuthors");
    autoChart("rapportResponsiblesChart",charts.rapportJourExtended,"rapportResponsibles");
    autoChart("rapportAssistantsChart",charts.rapportJourExtended,"rapportAssistants");
    autoChart("rapportBooksChart",charts.rapportJourExtended,"rapportBooks");
    autoChart("rapportChaptersChart",charts.rapportJourExtended,"rapportChapters");
    autoChart("rapportVolumeChart",charts.rapportJourExtended,"rapportVolume");
    autoChart("rapportCoherenceChart",charts.rapportJourExtended,"rapportCoherence");
    autoChart("rapportScatterPresentOfferingChart",charts.rapportJourExtended,"rapportScatterPresentOffering");
    autoChart("rapportScatterNewBornChart",charts.rapportJourExtended,"rapportScatterNewBorn");
    autoChart("rapportOfferingPerPresentChart",charts.rapportJourExtended,"rapportOfferingPerPresent");
    autoChart("rapportDelayChart",charts.rapportJourExtended,"rapportDelay");
  }
  if(charts.financeExtended) {
    autoChart("financeSeasonalityChart",charts.financeExtended,"financeSeasonality");
    autoChart("financeRapportDirectChart",charts.financeExtended,"financeRapportDirect");
    autoChart("financeReconciliationChart",charts.financeExtended,"financeReconciliation");
    autoChart("financeOffrandeDistributionChart",charts.financeExtended,"financeOffrandeDistribution");
    autoChart("financeDimesMonthlyChart",charts.financeExtended,"financeDimesMonthly");
    autoChart("financeDimeursChart",charts.financeExtended,"financeDimeurs");
    autoChart("financeDimesYoYChart",charts.financeExtended,"financeDimesYoY");
    autoChart("financeDimeDistributionChart",charts.financeExtended,"financeDimeDistribution");
    autoChart("financeDimeRegularityChart",charts.financeExtended,"financeDimeRegularity");
    autoChart("financeTopDimeursChart",charts.financeExtended,"financeTopDimeurs");
    autoChart("financeWithdrawalsChart",charts.financeExtended,"financeWithdrawals");
    autoChart("financeWithdrawalsCentreChart",charts.financeExtended,"financeWithdrawalsCentre");
    autoChart("financeWithdrawalsOperatorChart",charts.financeExtended,"financeWithdrawalsOperator");
    autoChart("financeFluxChart",charts.financeExtended,"financeFlux");
    autoChart("financeSourceChart",charts.financeExtended,"financeSource");
    autoChart("financeRatioChart",charts.financeExtended,"financeRatio");
  }
  if(charts.rapportExtended) {
    autoChart("rapportDelayChart",charts.rapportExtended,"rapportDelay");
    autoChart("rapportHeatmapChart",charts.rapportExtended,"rapportHeatmap");
    autoChart("rapportIndividualChart",charts.rapportExtended,"rapportIndividual");
    autoChart("rapportCreditedChart",charts.rapportExtended,"rapportCredited");
    autoChart("rapportSubmissionChart",charts.rapportExtended,"rapportSubmission");
    autoChart("rapportCancellationChart",charts.rapportExtended,"rapportCancellation");
    autoChart("rapportReminderTypeChart",charts.rapportExtended,"rapportReminderType");
    autoChart("rapportReminderChannelChart",charts.rapportExtended,"rapportReminderChannel");
    autoChart("rapportEmailFailureChart",charts.rapportExtended,"rapportEmailFailure");
    autoChart("rapportAttemptsChart",charts.rapportExtended,"rapportAttempts");
    autoChart("rapportRecipientsChart",charts.rapportExtended,"rapportRecipients");
    autoChart("rapportErrorsChart",charts.rapportExtended,"rapportErrors");
    autoChart("rapportScoringEvolutionChart",charts.rapportExtended,"rapportScoringEvolution");
    autoChart("rapportLevelChart",charts.rapportExtended,"rapportLevel");
    autoChart("rapportScoringScatterChart",charts.rapportExtended,"rapportScoringScatter");
    autoChart("rapportLeaderboardChart",charts.rapportExtended,"rapportLeaderboard");
    autoChart("rapportAuditChart",charts.rapportExtended,"rapportAudit");
    autoChart("rapportCalendarErrorChart",charts.rapportExtended,"rapportCalendarError");
  }
  if(charts.structureExtended) {
    autoChart("structureZonesChart",charts.structureExtended,"structureZones");
    autoChart("structureDaysChart",charts.structureExtended,"structureDays");
    autoChart("structureHoursChart",charts.structureExtended,"structureHours");
    autoChart("structurePresentationChart",charts.structureExtended,"structurePresentation");
    autoChart("structureDeclaredRealChart",charts.structureExtended,"structureDeclaredReal");
    autoChart("structureAgeChart",charts.structureExtended,"structureAge");
    autoChart("structureSlotsChart",charts.structureExtended,"structureSlots");
    autoChart("structureBacentasChart",charts.structureExtended,"structureBacentas");
    autoChart("structureCoverageChart",charts.structureExtended,"structureCoverage");
    autoChart("structureTeamChart",charts.structureExtended,"structureTeam");
    autoChart("structureCulteBacentaChart",charts.structureExtended,"structureCulteBacenta");
    autoChart("structureSundayChart",charts.structureExtended,"structureSunday");
    autoChart("structureResponsibilitiesChart",charts.structureExtended,"structureResponsibilities");
    autoChart("structurePublicationChart",charts.structureExtended,"structurePublication");
    autoChart("structureCompletenessChart",charts.structureExtended,"structureCompleteness");
  }
  if(charts.formationExtended) {
    autoChart("formationClassesChart",charts.formationExtended,"formationClasses");
    autoChart("formationCompletionChart",charts.formationExtended,"formationCompletion");
    autoChart("formationModulesChart",charts.formationExtended,"formationModules");
    autoChart("formationOralChart",charts.formationExtended,"formationOral");
    autoChart("formationWrittenChart",charts.formationExtended,"formationWritten");
    autoChart("formationNotesChart",charts.formationExtended,"formationNotes");
    autoChart("formationCorrelationChart",charts.formationExtended,"formationCorrelation");
    autoChart("formationInscriptionChart",charts.formationExtended,"formationInscription");
    autoChart("formationExamChart",charts.formationExtended,"formationExam");
    autoChart("formationFormateursChart",charts.formationExtended,"formationFormateurs");
    autoChart("formationFunnelChart",charts.formationExtended,"formationFunnel");
    autoChart("formationExternalChart",charts.formationExtended,"formationExternal");
  }
  if(charts.spiritualExtended) {
    autoChart("spiritualCompletionChart",charts.spiritualExtended,"spiritualCompletion");
    autoChart("spiritualDayChart",charts.spiritualExtended,"spiritualDay");
    autoChart("spiritualPrayerChart",charts.spiritualExtended,"spiritualPrayer");
    autoChart("spiritualMeditationChart",charts.spiritualExtended,"spiritualMeditation");
    autoChart("spiritualJourFlowChart",charts.spiritualExtended,"spiritualJourFlow");
    autoChart("spiritualJeuneChart",charts.spiritualExtended,"spiritualJeune");
    autoChart("spiritualBooksChart",charts.spiritualExtended,"spiritualBooks");
    autoChart("spiritualThemesChart",charts.spiritualExtended,"spiritualThemes");
    autoChart("spiritualActivitiesChart",charts.spiritualExtended,"spiritualActivities");
    autoChart("spiritualRadarChart",charts.spiritualExtended,"spiritualRadar");
    autoChart("spiritualObservationsChart",charts.spiritualExtended,"spiritualObservations");
  }
  if(charts.pastoralExtended) {
    autoChart("pastoralEvolutionChart",charts.pastoralExtended,"pastoralEvolution");
    autoChart("pastoralVisitorsChart",charts.pastoralExtended,"pastoralVisitors");
    autoChart("pastoralBacentasChart",charts.pastoralExtended,"pastoralBacentas");
    autoChart("pastoralSeasonalityChart",charts.pastoralExtended,"pastoralSeasonality");
    autoChart("pastoralIdentifiedChart",charts.pastoralExtended,"pastoralIdentified");
    autoChart("pastoralDocumentationChart",charts.pastoralExtended,"pastoralDocumentation");
  }
  if(charts.eventExtended) {
    autoChart("eventDensityChart",charts.eventExtended,"eventDensity");
    autoChart("eventDurationChart",charts.eventExtended,"eventDuration");
    autoChart("eventPlacesChart",charts.eventExtended,"eventPlaces");
    autoChart("eventPublicationChart",charts.eventExtended,"eventPublication");
    autoChart("eventCompletenessChart",charts.eventExtended,"eventCompleteness");
    autoChart("eventAlbumChart",charts.eventExtended,"eventAlbum");
    autoChart("eventResponsibleChart",charts.eventExtended,"eventResponsible");
  }
  if(charts.mediaExtended) {
    autoChart("mediaYearsChart",charts.mediaExtended,"mediaYears");
    autoChart("mediaCategoriesChart",charts.mediaExtended,"mediaCategories");
    autoChart("mediaStatusesChart",charts.mediaExtended,"mediaStatuses");
    autoChart("mediaPhotosChart",charts.mediaExtended,"mediaPhotos");
    autoChart("mediaUploadsChart",charts.mediaExtended,"mediaUploads");
    autoChart("mediaLegendChart",charts.mediaExtended,"mediaLegend");
    autoChart("mediaFormatsChart",charts.mediaExtended,"mediaFormats");
    autoChart("mediaFaqChart",charts.mediaExtended,"mediaFaq");
  }
  if(charts.systemExtended) {
    var systemMap={
      systemNotificationTimeChart:"notificationsTime",
      systemNotificationTypeChart:"notificationTypes",
      systemNotificationReadChart:"notificationRead",
      systemNotificationRecipientChart:"notificationRecipients",
      systemPwaTimeChart:"pwaTime",
      systemPwaActionChart:"pwaActions",
      systemPwaStatusChart:"pwaStatus",
      systemPwaAttemptsChart:"pwaAttempts",
      systemPwaSchemaChart:"pwaSchema",
      systemPwaEntityChart:"pwaEntities",
      systemPwaUserChart:"pwaUsers"
    };
    Object.keys(systemMap).forEach(function(id){autoChart(id,charts.systemExtended[systemMap[id]],id.replace("Chart",""));});
  }
  if(charts.crossExtended) {
    autoChart("crossPresenceReportChart",charts.crossExtended,"crossPresenceReport");
    autoChart("crossNewFichesChart",charts.crossExtended,"crossNewFiches");
    autoChart("crossDisciplineChart",charts.crossExtended,"crossDiscipline");
    autoChart("crossVisitsGrowthChart",charts.crossExtended,"crossVisitsGrowth");
    autoChart("crossLoadChart",charts.crossExtended,"crossLoad");
    autoChart("crossFormationResponsibilityChart",charts.crossExtended,"crossFormationResponsibility");
    autoChart("crossBasontaAssiduiteChart",charts.crossExtended,"crossBasontaAssiduite");
    autoChart("crossFelicitationPunctualityChart",charts.crossExtended,"crossFelicitationPunctuality");
    autoChart("crossDimesAssiduiteChart",charts.crossExtended,"crossDimesAssiduite");
    autoChart("crossFunnelChart",charts.crossExtended,"crossFunnel");
  }
})();
