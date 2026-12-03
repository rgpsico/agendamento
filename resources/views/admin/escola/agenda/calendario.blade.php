<x-admin.layout title="Calendário">
   
   <!-- Modal -->
<!-- Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="eventModalLabel">Agendar Aula</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <form id="eventForm">
          <div class="form-group">
            <label for="selectAluno">Aluno</label>
            <select class="form-control" id="selectAluno">
              @foreach($model->alunos as $aluno)
                  <option value="{{ $aluno->usuario->id }}">{{ $aluno->usuario->nome }}</option>
              @endforeach
          </select>
          </div>
          <div class="form-group">
            <label for="eventStart">Data Inicial</label>
            <input type="date" class="form-control" id="eventStart">
          </div>
          <div class="form-group">
            <label for="eventEnd">Data Final</label>
            <input type="date" class="form-control" id="eventEnd">
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-primary" id="saveEvent">Agendar</button>
      </div>
    </div>
  </div>
</div>


   
    <div class="page-wrapper">
        <div class="content container-fluid" style="padding: 5%">
        
            <!-- Page Header -->
            <div class="row">
                <div class="col-10">
                    <h3 class="page-title">Calendário</h3>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route('cliente.dashboard') }}">Admin</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('agenda.index') }}">Agenda</a>
                        </li>
                        <li class="breadcrumb-item active">Calendário</li>
                  
                    </ul>
                </div>
            </div>

          
            <!-- /Page Header -->

            
            <div class="row">
                <div class="col-md-12">
                    <div id='calendar1'></div>
                </div>
         </div>			
    </div>

    <style>
    /* mês: o texto da professora quebra linha em vez de ser cortado ("Ana Lima · 4 turmas · 12 alunos") */
    #calendar1 .fc-day-grid-event .fc-content{white-space:normal;line-height:1.25;padding:1px 2px}
    #calendar1 .fc-day-grid-event{margin-bottom:2px}
    @media (max-width:600px){ #calendar1 .fc-day-grid-event .fc-content{font-size:.68rem} }
</style>
<script>
        $(document).ready(function() {
            $('#calendar1').fullCalendar({
                locale: 'pt-br',
                eventLimit: 5,
                height: 'auto',           // sem altura fixa: no celular o mês não corta as semanas
                eventRender: function (evento, elemento) {
                    // celular: texto curto no mês ("Ana · 9"); o completo fica no toque/título
                    if (evento.curto && window.innerWidth < 700) {
                        elemento.find('.fc-title').text(evento.curto);
                    }
                    elemento.attr('title', evento.title);
                },
                lazyFetching: false,      // mês traz um resumo por dia; semana e dia trazem as turmas: cada visão busca de novo
                timeFormat: 'H:mm',
                slotLabelFormat: 'H:mm',
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                selectable: true,
                select: function(start, end, allDay) {
                    // Mostra o modal quando um dia é selecionado
                    $('#eventModal').modal('show');
    
                    // Quando o botão "Salvar" no modal é clicado
                    $('#saveEvent').on('click', function() {
                        var title = $('#eventTitle').val();
                        var start = $('#eventStart').val();
                        var end = $('#eventEnd').val();
    
                        if (title) {
                            // Adiciona o evento ao calendário
                            $('#calendar1').fullCalendar('renderEvent',
                                {
                                    title: title,
                                    start: start,
                                    end: end,
                                    allDay: allDay
                                },
                                true
                            );
                        }
                        
                        $('#eventModal').modal('hide');
                        $('#eventForm')[0].reset();
                    });
                },
                events: '/cliente/professor/agendamentos'
            });
        });
    </script>
    
    
    
</x-layoutsadmin>