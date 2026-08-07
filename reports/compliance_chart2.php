<script>
	$(function () {
		var datacat = <?php echo $datacat; ?>;
		var datacomp = <?php echo $datacomp; ?>;
		var datadcomp = <?php echo $datadcomp; ?>;
		var dataincon = <?php echo $dataincon; ?>;
		Highcharts.chart("container", {
		    chart: {
		        polar: true,
		        type: 'line',
		        margin: [20,0,70,0]
		    },

		    title: {
		        text: null,
		        align: 'left',
		    },

		    pane: {
		        size: '100%'
		    },

		    xAxis: {
		        categories: datacat,
		        tickmarkPlacement: 'on',
		        lineWidth: 0
		    },

		    yAxis: {
		        gridLineInterpolation: 'polygon',
		        lineWidth: 1,
		        min: 0
		    },

		    tooltip: {
		        shared: true,
		        pointFormat: '<span style="color:{series.color}">{series.name}: <b>{point.y:,.0f}</b></span><br/>'
		    },

		    legend: {
		        align: 'center',
		        verticalAlign: 'bottom',
		        layout: 'horizontal',
		    },

		    series: [{
		        name: 'Complies',
		        data: datacomp,
		        pointPlacement: 'on',
		        color: '#28a745'
		    }, {
		        name: 'Does not comply',
		        data: datadcomp,
		        pointPlacement: 'on',
		        color: '#dc3545'
		    }, {
		        name: 'Inconclusive',
		        data: dataincon,
		        pointPlacement: 'on',
		        color: '#fd7e14'
		    } ],

		    responsive: {
		        rules: [{
		            condition: {
		                maxWidth: 500
		            },
		            chartOptions: {
		                legend: {
		                    align: 'center',
		                    verticalAlign: 'bottom',
		                    layout: 'horizontal'
		                },
		                pane: {
		                    size: '100%'
		                }
		            }
		        }]
		    }

		});	
	  })
</script>