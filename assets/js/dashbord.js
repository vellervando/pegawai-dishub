document.addEventListener('DOMContentLoaded', () => {
  const dataEl = document.getElementById('dashboardChartData');
  if (!dataEl) return;

  const payload = JSON.parse(dataEl.textContent || '{}');

  function wrapAxisLabel(label) {
    if (!label) return '';
    const words = String(label).trim().split(/\s+/);
    if (words.length >= 2) {
      const mid = Math.ceil(words.length / 2);
      return [words.slice(0, mid).join(' '), words.slice(mid).join(' ')];
    }
    if (label.length > 10) {
      return [label.slice(0, 8), label.slice(8)];
    }
    return label;
  }

  // ==========================================
  // 1. GRAFIK BATANG: UNIT KERJA
  // ==========================================
  const unitCanvas = document.getElementById('unitKerjaBarChart');
  if (unitCanvas && payload.unit_kerja) {
    const unitLabels = payload.unit_kerja.labels.map(wrapAxisLabel);
    const unitValues = payload.unit_kerja.values;

    new Chart(unitCanvas, {
      type: 'bar',
      data: {
        labels: unitLabels,
        datasets: [{
          label: 'Jumlah Pegawai',
          data: unitValues,
          backgroundColor: '#75c9b3',
          hoverBackgroundColor: '#5cb59e',
          barThickness: 18,
          borderRadius: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#16263e',
            padding: 10,
            cornerRadius: 8,
            callbacks: {
              title: (items) => {
                const idx = items[0].dataIndex;
                return payload.unit_kerja.labels[idx] || '';
              },
              label: (ctx) => ` ${ctx.parsed.y} Pegawai`
            }
          }
        },
        scales: {
          x: {
            grid: {
              color: '#edf1f7',
              tickLength: 0
            },
            border: {
              color: '#dce3ee'
            },
            ticks: {
              color: '#64748b',
              font: {
                family: "'Plus Jakarta Sans', sans-serif",
                size: 9.5,
                weight: '500'
              },
              maxRotation: 0,
              minRotation: 0,
              autoSkip: false
            }
          },
          y: {
            beginAtZero: true,
            suggestedMax: 50,
            ticks: {
              stepSize: 10,
              color: '#64748b',
              font: {
                family: "'Plus Jakarta Sans', sans-serif",
                size: 10
              },
              padding: 6
            },
            grid: {
              color: '#edf1f7'
            },
            border: {
              display: false,
              dash: [3, 3]
            }
          }
        }
      }
    });
  }

  // ==========================================
  // 2. GRAFIK AREA GARIS: PANGKAT/GOLONGAN
  // ==========================================
  const pangkatCanvas = document.getElementById('pangkatLineChart');
  if (pangkatCanvas && payload.pangkat) {
    const ctx = pangkatCanvas.getContext('2d');
    const pangkatLabels = payload.pangkat.labels;
    const pangkatValues = payload.pangkat.values;

    const areaGradient = ctx.createLinearGradient(0, 20, 0, 380);
    areaGradient.addColorStop(0, 'rgba(124, 116, 201, 0.32)');
    areaGradient.addColorStop(0.75, 'rgba(124, 116, 201, 0.08)');
    areaGradient.addColorStop(1, 'rgba(124, 116, 201, 0.01)');

    const hoverBadgePlugin = {
      id: 'hoverBadgePlugin',
      afterDatasetsDraw(chart) {
        const meta = chart.getDatasetMeta(0);
        if (!meta || !meta.data.length) return;

        const activeElements = chart.getActiveElements();
        if (!activeElements || activeElements.length === 0) return;

        const targetIndex = activeElements[0].index;
        const val = pangkatValues[targetIndex];
        const point = meta.data[targetIndex];
        const { x, y } = point.tooltipPosition();
        const text = String(val);

        const c = chart.ctx;
        c.save();
        c.font = "700 11px 'Plus Jakarta Sans', sans-serif";
        const textWidth = c.measureText(text).width;
        const boxW = Math.max(28, textWidth + 14);
        const boxH = 22;
        const boxX = x - boxW / 2;
        const boxY = y - boxH - 10;

        c.fillStyle = '#ffffff';
        c.strokeStyle = '#7c74c9';
        c.lineWidth = 1.3;
        c.beginPath();
        c.roundRect(boxX, boxY, boxW, boxH, 4);
        c.fill();
        c.stroke();

        c.beginPath();
        c.moveTo(x - 4, boxY + boxH);
        c.lineTo(x, boxY + boxH + 4);
        c.lineTo(x + 4, boxY + boxH);
        c.closePath();
        c.fillStyle = '#ffffff';
        c.fill();
        c.stroke();

        c.fillStyle = '#5f57b3';
        c.textAlign = 'center';
        c.textBaseline = 'middle';
        c.fillText(text, x, boxY + boxH / 2 + 0.5);
        c.restore();
      }
    };

    new Chart(pangkatCanvas, {
      type: 'line',
      data: {
        labels: pangkatLabels,
        datasets: [{
          label: 'Jumlah Pegawai',
          data: pangkatValues,
          borderColor: '#7c74c9',
          borderWidth: 1.8,
          backgroundColor: areaGradient,
          fill: true,
          tension: 0.04,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#7c74c9',
          pointBorderWidth: 1.6,
          pointRadius: 3.5,
          pointHoverRadius: 5.5,
          pointHoverBackgroundColor: '#7c74c9',
          pointHoverBorderColor: '#ffffff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: {
          padding: {
            top: 28,
            right: 12,
            left: 4
          }
        },
        interaction: {
          mode: 'index',
          intersect: false
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            enabled: false
          }
        },
        scales: {
          x: {
            grid: {
              color: '#eef2f7',
              tickLength: 0
            },
            border: {
              color: '#dce3ee'
            },
            ticks: {
              color: '#64748b',
              font: {
                family: "'Plus Jakarta Sans', sans-serif",
                size: 10,
                weight: '500'
              },
              padding: 6
            }
          },
          y: {
            beginAtZero: true,
            suggestedMax: 50,
            ticks: {
              stepSize: 10,
              color: '#64748b',
              font: {
                family: "'Plus Jakarta Sans', sans-serif",
                size: 10.5
              },
              padding: 8
            },
            grid: {
              color: '#eef2f7'
            },
            border: {
              display: false,
              dash: [3, 3]
            }
          }
        }
      },
      plugins: [hoverBadgePlugin]
    });
  }
});