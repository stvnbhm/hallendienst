/*
 * createListe
 * 
 * baue Liste auf
 * 
 */
function createListe(records) {
    var ni = $('#liste');
    var data=txt.split("|");
    var i=ni[0].children.length;
    var newtr = $('<tr></tr>');
    var newsp = $('<td>'+data[0]+'"</td>'); // mtgl
    newtr.append(newsp);
    var newsp = $('<td>'+data[1]+'"</td>'); // name
    newtr.append(newsp);
    var newsp = $('<td>'+data[2]+'"</td>'); // zutritt
    newtr.append(newsp);
    var newsp = $('<td>'+data[3]+'"</td>'); // info
    newtr.append(newsp);
    var txt=data[4]+"<br><button class='btn btn-primary "+data[6]+"' onclick='checkinout()'>"+data[5]+"</button>";
    var newsp = $(txt); // checkin
    newtr.append(newsp);
    ni.append(newtr);
}
